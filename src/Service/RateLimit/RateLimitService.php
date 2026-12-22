<?php

namespace App\Service\RateLimit;

use App\Exception\RateLimit\RateLimitExceededException;
use App\Repository\RateLimitSettingRepository;
use App\Repository\UserRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Lightweight file-locked fixed-window rate limiter.
 * Works without external dependencies and is shared across PHP workers on the same host.
 *
 * Tiers (per-minute windows):
 *  - anonymous visitors: per client IP
 *  - logged-in regular users: per user id
 *  - administrators: bypassed in the controller (never call this service)
 */
class RateLimitService
{
    private string $storageDir;

    public function __construct(
        private RateLimitSettingRepository $rateLimitSettingRepository,
        private UserRepository $userRepository,
        #[Autowire(env: 'RATE_LIMIT_ENABLED')]
        private string $enabled = 'true',
        #[Autowire(env: 'RATE_LIMIT_CREATE_ANON_PER_MINUTE')]
        private string $createAnonPerMinute = '5',
        #[Autowire(env: 'RATE_LIMIT_RESTORE_ANON_PER_MINUTE')]
        private string $restoreAnonPerMinute = '10',
        #[Autowire(env: 'RATE_LIMIT_CREATE_USER_PER_MINUTE')]
        private string $createUserPerMinute = '8',
        #[Autowire(env: 'RATE_LIMIT_RESTORE_USER_PER_MINUTE')]
        private string $restoreUserPerMinute = '30',
        #[Autowire(param: 'kernel.project_dir')]
        string $projectDir = '',
    ) {
        $base = $projectDir !== '' ? $projectDir : dirname(__DIR__, 3);
        $this->storageDir = rtrim($base, '/') . '/var/share/rate_limit';
    }

    public function isEnabled(): bool
    {
        return filter_var($this->enabled, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param int|null $userId null for anonymous visitors, user id for logged-in regular users
     */
    public function checkCreateEmailBox(string $clientIp, ?int $userId = null): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        if ($userId !== null) {
            $this->consume('create-user', 'user:' . $userId, $this->resolveUserCreateLimit($userId));

            return;
        }

        $this->consume('create-anon', 'ip:' . $clientIp, max(1, (int) $this->createAnonPerMinute));
    }

    /**
     * @param int|null $userId null for anonymous visitors, user id for logged-in regular users
     */
    public function checkRestoreEmailBox(string $clientIp, ?int $userId = null): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        if ($userId !== null) {
            $this->consume('restore-user', 'user:' . $userId, $this->resolveUserRestoreLimit());

            return;
        }

        $this->consume('restore-anon', 'ip:' . $clientIp, max(1, (int) $this->restoreAnonPerMinute));
    }

    private function resolveUserCreateLimit(int $userId): int
    {
        try {
            $user = $this->userRepository->find($userId);
            if (null !== $user && null !== $user->getRateLimitPerMinute()) {
                return max(1, $user->getRateLimitPerMinute());
            }

            $setting = $this->rateLimitSettingRepository->findCurrent();
            if (null !== $setting) {
                return max(1, $setting->getUserCreatePerMinute());
            }
        } catch (\Throwable) {
            // Database not migrated yet or unavailable: fall back to env defaults.
        }

        return max(1, (int) $this->createUserPerMinute);
    }

    private function resolveUserRestoreLimit(): int
    {
        try {
            $setting = $this->rateLimitSettingRepository->findCurrent();
            if (null !== $setting) {
                return max(1, $setting->getUserRestorePerMinute());
            }
        } catch (\Throwable) {
            // Fall back to env default.
        }

        return max(1, (int) $this->restoreUserPerMinute);
    }

    private function consume(string $bucket, string $key, int $limitPerMinute): void
    {
        if (!is_dir($this->storageDir) && !@mkdir($this->storageDir, 0775, true) && !is_dir($this->storageDir)) {
            return;
        }

        $file = $this->storageDir . '/' . hash('sha256', $bucket . '|' . $key) . '.json';
        $handle = @fopen($file, 'c+');
        if ($handle === false) {
            return;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return;
            }

            $raw = stream_get_contents($handle);
            $state = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
            if (!is_array($state)) {
                $state = [];
            }

            $now = time();
            $start = isset($state['start']) ? (int) $state['start'] : null;
            $count = isset($state['count']) ? (int) $state['count'] : 0;

            if ($start === null || ($now - $start) >= 60) {
                $start = $now;
                $count = 0;
            }

            if ($count >= $limitPerMinute) {
                throw new RateLimitExceededException(max(1, 60 - ($now - $start)));
            }

            $count++;

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode(['start' => $start, 'count' => $count]));
            fflush($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
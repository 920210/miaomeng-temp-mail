<?php

namespace App\Entity;

use App\Repository\RateLimitSettingRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RateLimitSettingRepository::class)]
#[ORM\Table(name: 'rate_limit_setting')]
class RateLimitSetting
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(options: ['default' => 8])]
    #[Assert\NotBlank(message: '请填写普通用户生成邮箱限速')]
    #[Assert\Range(min: 1, max: 1000, notInRangeMessage: '限速需在 {{ min }} ~ {{ max }} 次/分钟之间')]
    private int $userCreatePerMinute = 8;

    #[ORM\Column(options: ['default' => 30])]
    #[Assert\NotBlank(message: '请填写普通用户找回邮箱限速')]
    #[Assert\Range(min: 1, max: 1000, notInRangeMessage: '限速需在 {{ min }} ~ {{ max }} 次/分钟之间')]
    private int $userRestorePerMinute = 30;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserCreatePerMinute(): int
    {
        return $this->userCreatePerMinute;
    }

    public function setUserCreatePerMinute(int $userCreatePerMinute): static
    {
        $this->userCreatePerMinute = max(1, $userCreatePerMinute);
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getUserRestorePerMinute(): int
    {
        return $this->userRestorePerMinute;
    }

    public function setUserRestorePerMinute(int $userRestorePerMinute): static
    {
        $this->userRestorePerMinute = max(1, $userRestorePerMinute);
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
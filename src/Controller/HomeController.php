<?php

namespace App\Controller;

use App\DTO\Response\DomainResponseDto;
use App\Entity\User;
use App\Repository\BlogRepository;
use App\Repository\DomainRepository;
use App\Repository\TemporaryEmailBoxRepository;
use App\Service\Handler\TemporaryEmailBox\CreateEmailBoxHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    public function __construct(
        private BlogRepository $blogRepository,
        private DomainRepository $domainRepository,
        private TemporaryEmailBoxRepository $temporaryEmailBoxRepository,
        private CreateEmailBoxHandler $createEmailBoxHandler,
        #[Autowire(env: 'LINUXDO_CLIENT_ID')] private string $linuxdoClientId = '',
        #[Autowire(env: 'LINUXDO_CLIENT_SECRET')] private string $linuxdoClientSecret = '',
    ) {
    }

    #[Route('/', name: 'app_home')]
    public function index(Request $request): Response
    {
        // Always a strict boolean: anonymous and regular users are false.
        $isPremium = $this->isGranted(User::ROLE_PREMIUM);
        $user = $this->getUser();
        $user = $user instanceof User ? $user : null;

        // Premium users see every active domain; signed-in users see the public (non-premium) ones.
        $domains = [];
        if ($isPremium) {
            $domains = array_map(DomainResponseDto::fromEntity(...), $this->domainRepository->findActiveDomains());
        } elseif ($user !== null) {
            $domains = array_map(
                DomainResponseDto::fromEntity(...),
                array_values(array_filter(
                    $this->domainRepository->findActiveDomains(),
                    static fn ($domain) => !$domain->isPremium()
                ))
            );
        }

        $account = [
            'loggedIn' => $user !== null,
            'name' => $user?->getDisplayName() ?: ($user?->getEmail() ?? ''),
            'avatarUrl' => $user?->getAvatarUrl(),
            'quotaUsed' => $user !== null ? $this->temporaryEmailBoxRepository->countByOwner($user) : 0,
            'quotaLimit' => $this->createEmailBoxHandler->getQuota(),
            'linuxdoEnabled' => trim($this->linuxdoClientId) !== '' && trim($this->linuxdoClientSecret) !== '',
        ];

        $loginError = $request->query->get('login_error');
        $loginError = is_string($loginError) && $loginError !== '' ? mb_substr($loginError, 0, 300) : null;

        return $this->render('home/index.html.twig', [
            'blogs' => $this->blogRepository->findBy([], ['createdAt' => 'DESC'], 4),
            'loginError' => $loginError,
            'isPremium' => $isPremium,
            'domains' => $domains,
            'account' => $account,
        ]);
    }
}

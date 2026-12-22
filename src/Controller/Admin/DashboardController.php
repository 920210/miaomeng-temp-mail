<?php

namespace App\Controller\Admin;

use App\Repository\DomainRepository;
use App\Repository\ReceivedEmailRepository;
use App\Repository\TemporaryEmailBoxRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private DomainRepository $domainRepository,
        private TemporaryEmailBoxRepository $temporaryEmailBoxRepository,
        private ReceivedEmailRepository $receivedEmailRepository,
    ) {
    }

    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'activeDomainsCount' => $this->domainRepository->countOfActiveDomains(),
            'temporaryEmailBoxCount' => $this->temporaryEmailBoxRepository->count(),

            'receivedEmailsWithEmailBoxCount' => $this->receivedEmailRepository->countWithTemporaryEmailBox(),
            'receivedEmailsWithoutEmailBoxCount' => $this->receivedEmailRepository->countWithoutTemporaryEmailBox(),

            'readEmails' => $this->receivedEmailRepository->countReadEmails(),
            'unreadEmails' => $this->receivedEmailRepository->countUnreadEmails(),
            'emailsWithReadSubjects' => $this->receivedEmailRepository->countEmailWithReadSubjects(),

            'oldestReceivedEmailAt' => $this->receivedEmailRepository->findOneBy([], ['createdAt' => 'ASC']),
            'newestReceivedEmailAt' => $this->receivedEmailRepository->findOneBy([], ['createdAt' => 'DESC']),

            'topCountriesByReceivedEmails' => $this->receivedEmailRepository->findTopCountriesByReceivedEmailCount(),
            'topCountriesByEmailBoxes' => $this->temporaryEmailBoxRepository->findTopCountriesByEmailBoxCount(),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setFaviconPath('favicon.png')
            ->generateRelativeUrls()
            ->setTitle('喵盟临时邮箱 · 管理后台');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('仪表盘', 'fas fa-home');
        yield MenuItem::linkTo(DomainCrudController::class, '域名管理', 'fas fa-globe');
        yield MenuItem::linkTo(BlogCrudController::class, '博客文章', 'fas fa-pen');
        yield MenuItem::section('用户与数据');
        yield MenuItem::linkTo(UserCrudController::class, '用户', 'fas fa-user');
        yield MenuItem::linkTo(RateLimitSettingCrudController::class, '限速设置', 'fas fa-gauge-high');
        yield MenuItem::linkTo(TemporaryEmailBoxCrudController::class, '临时邮箱', 'fas fa-paper-plane');
        yield MenuItem::linkTo(ReceivedEmailCrudController::class, '收到的邮件', 'fas fa-envelope');
    }
}

<?php

namespace App\Controller\Admin;

use App\Entity\RateLimitSetting;
use App\Repository\RateLimitSettingRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class RateLimitSettingCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly RateLimitSettingRepository $rateLimitSettingRepository,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return RateLimitSetting::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('限速设置')
            ->setEntityLabelInPlural('限速设置')
            ->setPageTitle(Crud::PAGE_EDIT, '限速设置')
            ->setHelp(Crud::PAGE_EDIT, '修改后立即生效。匿名用户固定为每 IP 每分钟生成 5 次、找回 10 次；管理员登录后不限速。');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IntegerField::new('userCreatePerMinute', '普通用户每分钟生成邮箱上限')
            ->setHelp('已登录普通用户（ROLE_USER）按账号 ID 统计，默认 8 次/分钟；管理员不受限。');
        yield IntegerField::new('userRestorePerMinute', '普通用户每分钟找回邮箱上限')
            ->setHelp('默认 30 次/分钟。');
        yield DateTimeField::new('updatedAt', '最后修改时间')->onlyOnIndex()->setDisabled();
    }

    public function index(AdminContext $context): Response
    {
        $setting = $this->rateLimitSettingRepository->getOrCreate();
        $url = $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::EDIT)
            ->setEntityId($setting->getId())
            ->generateUrl();

        return $this->redirect($url);
    }
}
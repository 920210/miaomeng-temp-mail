<?php

namespace App\Controller\Admin;

use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class UserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->setDisabled(),
            TextField::new('email'),
            TextField::new('newPassword')->hideOnIndex(),
            TextField::new('password')->setDisabled()->hideOnIndex(),
            IntegerField::new('rateLimitPerMinute', '每分钟生成邮箱上限')
                ->setRequired(false)
                ->setHelp('仅对普通登录用户生效；留空或填 0 表示使用后台「限速设置」的全局默认值；管理员账号始终不限速。'),
            ChoiceField::new('roles')
                ->setChoices(array_combine(User::ROLES, User::ROLES))
                ->allowMultipleChoices()
                ->renderExpanded()
                ->renderAsBadges(),
            AssociationField::new('temporaryEmailBoxes'),
        ];
    }
}

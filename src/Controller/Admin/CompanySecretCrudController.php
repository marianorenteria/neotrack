<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\CompanySecret;
use App\Security\SecretCatalog;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminCrud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;

#[AdminCrud(routePath: 'secrets', routeName: 'secrets')]
final class CompanySecretCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return CompanySecret::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Agency secret')
            ->setEntityLabelInPlural('Agency secrets')
            ->setDefaultSort(['name' => 'ASC'])
            ->setSearchFields(['name', 'company.name'])
            ->setPageTitle(Crud::PAGE_INDEX, 'Agency secrets');
    }

    public function configureFields(string $pageName): iterable
    {
        $names = SecretCatalog::names();

        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('company');
        yield ChoiceField::new('name')->setChoices(array_combine($names, $names));
        yield TextField::new('maskedValue', 'Value')
            ->hideOnForm()
            ->setHelp('Only a masked hint is shown. The full key is never displayed.');
        yield Field::new('plainValue', 'Secret value')
            ->setFormType(PasswordType::class)
            ->setFormTypeOption('always_empty', true)
            ->setFormTypeOption('required', Crud::PAGE_NEW === $pageName)
            ->onlyOnForms()
            ->setHelp('Stored with sodium secretbox. The full value is never shown again. On edit, leave this blank to keep the current secret.');
        yield DateTimeField::new('updatedAt')->hideOnForm();
    }
}

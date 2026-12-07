<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\CompanyLeadFinderSettings;
use App\LeadFinder\LeadFinderLeadType;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminCrud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;

#[AdminCrud(routePath: 'lead-finder', routeName: 'lead_finder')]
final class CompanyLeadFinderSettingsCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return CompanyLeadFinderSettings::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Lead finder settings')
            ->setEntityLabelInPlural('Lead finder settings')
            ->setDefaultSort(['id' => 'ASC'])
            ->setSearchFields(['company.name'])
            ->setPageTitle(Crud::PAGE_INDEX, 'Lead finder');
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('company');
        yield BooleanField::new('enabled')
            ->setHelp('Leave this off until prospect search is implemented. Zoho lead write-back is also deferred.');
        yield ChoiceField::new('leadTypes')
            ->setChoices(LeadFinderLeadType::choices())
            ->allowMultipleChoices()
            ->renderExpanded()
            ->setHelp('Referrers, buyers, or both. Selecting both searches the two audiences.');
        yield ArrayField::new('markets')
            ->setHelp('Placeholder. One market per entry, such as "San Diego County, California". Not used until prospect search ships.');
        yield ArrayField::new('zones')
            ->setHelp('Placeholder. Zones inside those markets. Not used until prospect search ships.');
        yield TextareaField::new('qualificationPromptOverride')
            ->setHelp('Optional override of the narrative qualification prompt. Leave empty to use the platform prompt.')
            ->hideOnIndex();
        yield TextareaField::new('qualificationCriteriaOverride')
            ->setHelp('Optional override of the structured qualification criteria (the JEV JSON block). Leave empty to use the platform criteria.')
            ->hideOnIndex();
    }
}

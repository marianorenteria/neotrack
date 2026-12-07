<?php

declare(strict_types=1);

namespace App\Doctrine\Filter;

use App\Tenant\TenantAwareInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Scopes tenant-owned entities to the company id set for the current request.
 * An enabled filter with no company id matches nothing, so a missed parameter cannot leak rows.
 */
final class CompanyFilter extends SQLFilter
{
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias): string
    {
        $reflection = $targetEntity->getReflectionClass();
        if ($reflection === null || !$reflection->implementsInterface(TenantAwareInterface::class)) {
            return '';
        }

        if (!$targetEntity->hasAssociation('company') || !$targetEntity->isAssociationWithSingleJoinColumn('company')) {
            return '';
        }

        if (!$this->hasParameter('company_id')) {
            return '1 = 0';
        }

        $column = $targetEntity->getSingleAssociationJoinColumnName('company');

        return sprintf('%s.%s = %s', $targetTableAlias, $column, $this->getParameter('company_id'));
    }
}

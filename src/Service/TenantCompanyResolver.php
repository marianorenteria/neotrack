<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Company;
use App\Entity\User;
use App\Repository\CompanyRepository;
use App\Tenant\TenantContext;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * The company the current request is acting for.
 * A platform admin who has switched uses that company; otherwise the signed-in user's company.
 */
final class TenantCompanyResolver
{
    public function __construct(
        private TenantContext $tenantContext,
        private CompanyRepository $companies,
        private Security $security,
    ) {
    }

    public function currentCompany(): ?Company
    {
        $companyId = $this->tenantContext->getCompanyId();
        if ($companyId !== null) {
            return $this->companies->find($companyId);
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return null;
        }

        return $user->getCompany();
    }
}

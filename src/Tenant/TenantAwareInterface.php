<?php

declare(strict_types=1);

namespace App\Tenant;

use App\Entity\Company;

/**
 * Implemented by entities that belong to one agency (Company).
 * The Doctrine company filter constrains these rows by company_id.
 */
interface TenantAwareInterface
{
    public function getCompany(): ?Company;

    public function setCompany(?Company $company): static;
}

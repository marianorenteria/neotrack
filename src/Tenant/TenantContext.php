<?php

declare(strict_types=1);

namespace App\Tenant;

/**
 * Request-scoped view of which agency the current request is working in.
 * Platform admins (ROLE_ADMIN) bypass the filter until they switch into a company.
 */
final class TenantContext
{
    public const SESSION_KEY = '_tenant_company_id';

    private bool $platformAdmin = false;

    private bool $bypassing = true;

    private ?int $companyId = null;

    public function apply(?int $companyId, bool $platformAdmin, bool $bypassing): void
    {
        $this->companyId = $companyId;
        $this->platformAdmin = $platformAdmin;
        $this->bypassing = $bypassing;
    }

    public function isPlatformAdmin(): bool
    {
        return $this->platformAdmin;
    }

    public function isBypassing(): bool
    {
        return $this->bypassing;
    }

    public function getCompanyId(): ?int
    {
        return $this->companyId;
    }
}

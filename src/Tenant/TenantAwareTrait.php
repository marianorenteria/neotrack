<?php

declare(strict_types=1);

namespace App\Tenant;

use App\Entity\Company;
use Doctrine\ORM\Mapping as ORM;

/**
 * Owning ManyToOne used by tenant-owned entities that do not already map company themselves.
 * User and ZohoCRM keep their own associations and only implement TenantAwareInterface.
 */
trait TenantAwareTrait
{
    #[ORM\ManyToOne(targetEntity: Company::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Company $company = null;

    public function getCompany(): ?Company
    {
        return $this->company;
    }

    public function setCompany(?Company $company): static
    {
        $this->company = $company;

        return $this;
    }
}

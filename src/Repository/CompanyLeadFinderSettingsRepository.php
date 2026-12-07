<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CompanyLeadFinderSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CompanyLeadFinderSettings>
 */
class CompanyLeadFinderSettingsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CompanyLeadFinderSettings::class);
    }
}

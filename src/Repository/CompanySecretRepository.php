<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Company;
use App\Entity\CompanySecret;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CompanySecret>
 */
class CompanySecretRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CompanySecret::class);
    }

    /**
     * Looks up one secret for an explicit company.
     * The tenant filter is suspended for this query so the company argument wins over the request scope.
     */
    public function findOneByCompanyAndName(Company $company, string $name): ?CompanySecret
    {
        $filters = $this->getEntityManager()->getFilters();
        $wasEnabled = $filters->has('company_filter') && $filters->isEnabled('company_filter');
        if ($wasEnabled) {
            $filters->disable('company_filter');
        }

        try {
            return $this->createQueryBuilder('secret')
                ->andWhere('secret.company = :company')
                ->andWhere('secret.name = :name')
                ->setParameter('company', $company)
                ->setParameter('name', $name)
                ->getQuery()
                ->getOneOrNullResult();
        } finally {
            if ($wasEnabled) {
                $filters->enable('company_filter');
            }
        }
    }
}

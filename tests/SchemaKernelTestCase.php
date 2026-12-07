<?php

declare(strict_types=1);

namespace App\Tests;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class SchemaKernelTestCase extends KernelTestCase
{
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->resetSchema();
    }

    protected function resetSchema(): void
    {
        $this->entityManager->clear();
        $connection = $this->entityManager->getConnection();
        $isSqlite = $connection->getDatabasePlatform() instanceof SQLitePlatform;
        $schemaManager = $connection->createSchemaManager();

        if ($isSqlite) {
            $connection->executeStatement('PRAGMA foreign_keys = OFF');
        } else {
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        }

        foreach ($schemaManager->listTableNames() as $table) {
            $connection->executeStatement('DROP TABLE IF EXISTS '.$connection->quoteIdentifier($table));
        }

        if ($isSqlite) {
            $connection->executeStatement('PRAGMA foreign_keys = ON');
        } else {
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        }

        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $sql = (new SchemaTool($this->entityManager))->getCreateSchemaSql($metadata);
        foreach ($sql as $statement) {
            $connection->executeStatement($statement);
        }

        $filters = $this->entityManager->getFilters();
        if ($filters->isEnabled('company_filter')) {
            $filters->disable('company_filter');
        }
    }
}

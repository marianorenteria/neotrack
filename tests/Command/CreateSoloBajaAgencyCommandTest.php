<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Entity\Company;
use App\Entity\CompanyLeadFinderSettings;
use App\LeadFinder\LeadFinderLeadType;
use App\Tests\SchemaKernelTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class CreateSoloBajaAgencyCommandTest extends SchemaKernelTestCase
{
    public function testCommandCreatesSoloBajaOnce(): void
    {
        $application = new Application(self::$kernel);
        $command = $application->find('app:agency:create-solo-baja');
        $tester = new CommandTester($command);

        $this->assertSame(0, $tester->execute([]));
        $this->assertSame(0, $tester->execute([]));

        $companies = $this->entityManager->getRepository(Company::class)->findBy(['name' => 'Solo Baja']);
        $this->assertCount(1, $companies);

        $settings = $this->entityManager->getRepository(CompanyLeadFinderSettings::class)->findOneBy(['company' => $companies[0]]);
        $this->assertInstanceOf(CompanyLeadFinderSettings::class, $settings);
        $this->assertFalse($settings->isEnabled());
        $this->assertSame([LeadFinderLeadType::Both->value], $settings->getLeadTypes());
        $this->assertSame([
            'San Diego County, California',
            'Orange County, California',
        ], $settings->getMarkets());
    }
}

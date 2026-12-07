<?php

declare(strict_types=1);

namespace App\Tests\LeadFinder;

use App\Entity\CompanyLeadFinderSettings;
use App\LeadFinder\LeadFinderLeadType;
use PHPUnit\Framework\TestCase;

final class CompanyLeadFinderSettingsTest extends TestCase
{
    public function testBothExpandsToReferrersAndBuyers(): void
    {
        $settings = (new CompanyLeadFinderSettings())->setLeadTypes([LeadFinderLeadType::Both->value]);

        $this->assertTrue($settings->searchesReferrers());
        $this->assertTrue($settings->searchesBuyers());
        $this->assertSame(['referrers', 'buyers'], $settings->activeAudiences());
    }

    public function testIndividualAudiencesStaySeparate(): void
    {
        $referrers = (new CompanyLeadFinderSettings())->setLeadTypes([LeadFinderLeadType::Referrers->value]);
        $buyers = (new CompanyLeadFinderSettings())->setLeadTypes([LeadFinderLeadType::Buyers->value]);

        $this->assertSame(['referrers'], $referrers->activeAudiences());
        $this->assertSame(['buyers'], $buyers->activeAudiences());
    }

    public function testUnknownLeadTypeIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CompanyLeadFinderSettings())->setLeadTypes(['investors']);
    }

    public function testMarketsAndPromptPlaceholdersNormalizeEmptyValues(): void
    {
        $settings = (new CompanyLeadFinderSettings())
            ->setMarkets([' San Diego County, California ', '', 'San Diego County, California'])
            ->setZones(['North Park'])
            ->setQualificationPromptOverride('  ')
            ->setQualificationCriteriaOverride(' {"qualification":{}} ');

        $this->assertSame(['San Diego County, California'], $settings->getMarkets());
        $this->assertSame(['North Park'], $settings->getZones());
        $this->assertNull($settings->getQualificationPromptOverride());
        $this->assertSame('{"qualification":{}}', $settings->getQualificationCriteriaOverride());
    }
}

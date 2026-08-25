<?php

namespace App\Tests\Service;

use App\Entity\Company;
use App\Entity\ZohoCRM;
use App\Service\ZohoCRMService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ZohoCRMServiceTest extends TestCase
{
    private EntityManagerInterface $entityManager;
    private ZohoCRM $zohoCRM;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);

        $company = new Company();
        $company->setName('Test Company');

        $this->zohoCRM = (new ZohoCRM())
            ->setCompany($company)
            ->setApiToken('test_access_token')
            ->setRefreshToken('test_refresh_token')
            ->setApiDomain('https://www.zohoapis.com')
            ->setIsActive(true);
    }

    public function testAuthorizationUrlIncludesOfflineConsentAndState(): void
    {
        $service = $this->createService(new MockHttpClient());
        $url = $service->authorizationUrl('verified-state');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('https://accounts.zoho.com/oauth/v2/auth', strtok($url, '?'));
        $this->assertSame('test-client-id', $query['client_id']);
        $this->assertSame('offline', $query['access_type']);
        $this->assertSame('consent', $query['prompt']);
        $this->assertSame('verified-state', $query['state']);
    }

    public function testExchangeAuthorizationCodeStoresZohoTokenMetadata(): void
    {
        $service = $this->createService(new MockHttpClient(new MockResponse(json_encode([
            'access_token' => 'new_access_token',
            'refresh_token' => 'new_refresh_token',
            'api_domain' => 'https://www.zohoapis.eu',
            'expires_in' => 3600,
        ]))));

        $service->exchangeAuthorizationCode($this->zohoCRM, 'authorization-code');

        $this->assertSame('new_access_token', $this->zohoCRM->getApiToken());
        $this->assertSame('new_refresh_token', $this->zohoCRM->getRefreshToken());
        $this->assertSame('https://www.zohoapis.eu', $this->zohoCRM->getApiDomain());
        $this->assertNotNull($this->zohoCRM->getAccessTokenExpiresAt());
    }

    public function testRefreshTokenUpdatesAccessTokenAndExpiry(): void
    {
        $this->entityManager->expects($this->once())->method('flush');
        $service = $this->createService(new MockHttpClient(new MockResponse(json_encode([
            'access_token' => 'new_access_token',
            'expires_in' => 3600,
        ]))));

        $this->assertTrue($service->refreshToken($this->zohoCRM));
        $this->assertSame('new_access_token', $this->zohoCRM->getApiToken());
        $this->assertNotNull($this->zohoCRM->getAccessTokenExpiresAt());
    }

    public function testGetContactsUsesTheCompanyZohoApiDomain(): void
    {
        $this->zohoCRM->setApiDomain('https://www.zohoapis.eu');
        $this->zohoCRM->setAccessTokenExpiresAt((new \DateTime())->modify('+30 minutes'));
        $requestedUrl = null;
        $client = new MockHttpClient(static function (string $method, string $url) use (&$requestedUrl): MockResponse {
            $requestedUrl = $url;

            return new MockResponse(json_encode([
                'data' => [['id' => '123', 'First_Name' => 'John']],
            ]));
        });
        $service = $this->createService($client);

        $contacts = $service->getContacts($this->zohoCRM);

        $this->assertSame('John', $contacts[0]['First_Name']);
        $this->assertSame('https://www.zohoapis.eu/crm/v8/Contacts', $requestedUrl);
    }

    public function testExpiredAccessTokenIsRefreshedBeforeSyncingLeads(): void
    {
        $this->zohoCRM->setAccessTokenExpiresAt((new \DateTime())->modify('-1 minute'));
        $client = new MockHttpClient([
            new MockResponse(json_encode(['access_token' => 'refreshed_token', 'expires_in' => 3600])),
            new MockResponse(json_encode(['data' => [['id' => '456', 'Last_Name' => 'Doe']]])),
        ]);
        $service = $this->createService($client);

        $leads = $service->getLeads($this->zohoCRM);

        $this->assertSame('refreshed_token', $this->zohoCRM->getApiToken());
        $this->assertSame('Doe', $leads[0]['Last_Name']);
    }

    private function createService(HttpClientInterface $client): ZohoCRMService
    {
        return new ZohoCRMService(
            $this->entityManager,
            'test-client-id',
            'test-client-secret',
            'http://127.0.0.1:8000/admin/zohocrm/callback',
            'https://accounts.zoho.com',
            'ZohoCRM.modules.READ',
            $client,
        );
    }
}

<?php

namespace App\Service;

use App\Entity\ZohoCRM;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ZohoCRMService
{
    private const DEFAULT_API_DOMAIN = 'https://www.zohoapis.com';

    private HttpClientInterface $client;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private string $clientId,
        private string $clientSecret,
        private string $redirectUri,
        private string $accountsUrl,
        private string $scopes,
        ?HttpClientInterface $client = null,
    ) {
        $this->client = $client ?? HttpClient::create();
    }

    public function isConfigured(): bool
    {
        return '' !== trim($this->clientId)
            && '' !== trim($this->clientSecret)
            && '' !== trim($this->redirectUri);
    }

    public function authorizationUrl(string $state): string
    {
        $this->assertConfigured();

        return rtrim($this->accountsUrl, '/') . '/oauth/v2/auth?' . http_build_query([
            'scope' => $this->scopes,
            'client_id' => $this->clientId,
            'response_type' => 'code',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'redirect_uri' => $this->redirectUri,
            'state' => $state,
        ]);
    }

    public function exchangeAuthorizationCode(ZohoCRM $zohoCRM, string $code): void
    {
        $this->assertConfigured();

        $tokens = $this->requestTokens([
            'grant_type' => 'authorization_code',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $this->redirectUri,
            'code' => $code,
        ]);

        $this->applyTokens($zohoCRM, $tokens);
    }

    public function refreshToken(ZohoCRM $zohoCRM): bool
    {
        if (!$this->isConfigured() || !$zohoCRM->getRefreshToken()) {
            return false;
        }

        try {
            $tokens = $this->requestTokens([
                'grant_type' => 'refresh_token',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $zohoCRM->getRefreshToken(),
            ]);

            $this->applyTokens($zohoCRM, $tokens);
            $this->entityManager->flush();

            return true;
        } catch (\RuntimeException) {
            return false;
        }
    }

    public function getContacts(ZohoCRM $zohoCRM): array
    {
        return $this->getRecords($zohoCRM, 'Contacts');
    }

    public function getLeads(ZohoCRM $zohoCRM): array
    {
        return $this->getRecords($zohoCRM, 'Leads');
    }

    private function getRecords(ZohoCRM $zohoCRM, string $module): array
    {
        try {
            if ($this->shouldRefreshToken($zohoCRM) && !$this->refreshToken($zohoCRM)) {
                return [];
            }

            if (!$zohoCRM->getApiToken()) {
                return [];
            }

            $response = $this->client->request('GET', sprintf('%s/crm/v8/%s', $this->apiDomain($zohoCRM), $module), [
                'headers' => [
                    'Authorization' => 'Zoho-oauthtoken ' . $zohoCRM->getApiToken(),
                    'Accept' => 'application/json',
                ],
            ]);
            $data = $response->toArray(false);

            $zohoCRM->setLastSynced(new \DateTime());
            $this->entityManager->flush();

            return is_array($data['data'] ?? null) ? $data['data'] : [];
        } catch (ExceptionInterface) {
            return [];
        }
    }

    private function requestTokens(array $body): array
    {
        try {
            $response = $this->client->request('POST', rtrim($this->accountsUrl, '/') . '/oauth/v2/token', [
                'body' => $body,
            ]);
            $tokens = $response->toArray(false);
        } catch (ExceptionInterface $exception) {
            throw new \RuntimeException('Could not reach Zoho while requesting tokens.', 0, $exception);
        }

        if (!isset($tokens['access_token']) || !is_string($tokens['access_token'])) {
            throw new \RuntimeException('Zoho did not return an access token.');
        }

        return $tokens;
    }

    private function applyTokens(ZohoCRM $zohoCRM, array $tokens): void
    {
        $zohoCRM->setApiToken($tokens['access_token']);

        if (isset($tokens['refresh_token']) && is_string($tokens['refresh_token'])) {
            $zohoCRM->setRefreshToken($tokens['refresh_token']);
        }

        if (isset($tokens['api_domain']) && is_string($tokens['api_domain'])) {
            $zohoCRM->setApiDomain($tokens['api_domain']);
        }

        if (isset($tokens['expires_in'])) {
            $expiresAt = (new \DateTime())->setTimestamp(time() + max(0, (int) $tokens['expires_in'] - 60));
            $zohoCRM->setAccessTokenExpiresAt($expiresAt);
        }
    }

    private function shouldRefreshToken(ZohoCRM $zohoCRM): bool
    {
        $expiresAt = $zohoCRM->getAccessTokenExpiresAt();

        return !$zohoCRM->getApiToken() || (null !== $expiresAt && $expiresAt <= new \DateTime());
    }

    private function apiDomain(ZohoCRM $zohoCRM): string
    {
        return rtrim($zohoCRM->getApiDomain() ?: self::DEFAULT_API_DOMAIN, '/');
    }

    private function assertConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Zoho OAuth is not configured. Set ZOHO_CLIENT_ID, ZOHO_CLIENT_SECRET, and ZOHO_REDIRECT_URI.');
        }
    }
}

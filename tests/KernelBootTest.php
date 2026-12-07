<?php

declare(strict_types=1);

namespace App\Tests;

use App\Security\SecretCatalog;
use App\Service\SecretResolver;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class KernelBootTest extends WebTestCase
{
    public function testLoginPageBoots(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function testSecretResolverIsWiredForEveryCatalogKey(): void
    {
        self::bootKernel();
        $resolver = self::getContainer()->get(SecretResolver::class);

        $this->assertEqualsCanonicalizing(SecretCatalog::names(), $resolver->platformSecretNames());
    }
}

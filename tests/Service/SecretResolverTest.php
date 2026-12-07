<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Company;
use App\Entity\CompanySecret;
use App\Repository\CompanySecretRepository;
use App\Security\SecretCatalog;
use App\Security\SecretEncryptor;
use App\Service\SecretResolver;
use PHPUnit\Framework\TestCase;

final class SecretResolverTest extends TestCase
{
    private const KEY = 'a2tra2tra2tra2tra2tra2tra2tra2tra2tra2tra2s=';

    public function testAgencySecretOverridesThePlatformKey(): void
    {
        $company = (new Company())->setName('Solo Baja');
        $encryptor = new SecretEncryptor(self::KEY);
        $encrypted = $encryptor->encrypt('agency-openai-key');
        $secret = (new CompanySecret())
            ->setCompany($company)
            ->setName(SecretCatalog::OPENAI_API_KEY)
            ->setCiphertext($encrypted->ciphertext)
            ->setNonce($encrypted->nonce);

        $repository = $this->createMock(CompanySecretRepository::class);
        $repository->expects($this->once())
            ->method('findOneByCompanyAndName')
            ->with($company, SecretCatalog::OPENAI_API_KEY)
            ->willReturn($secret);

        $resolver = $this->resolver($repository, $encryptor);

        $this->assertSame('agency-openai-key', $resolver->resolve(SecretCatalog::OPENAI_API_KEY, $company));
    }

    public function testMissingAgencySecretFallsBackToThePlatformKey(): void
    {
        $company = (new Company())->setName('Solo Baja');
        $repository = $this->createMock(CompanySecretRepository::class);
        $repository->method('findOneByCompanyAndName')->willReturn(null);
        $resolver = $this->resolver($repository, new SecretEncryptor(self::KEY));

        $this->assertSame('platform-openai-key', $resolver->resolve(SecretCatalog::OPENAI_API_KEY, $company));
        $this->assertSame('platform-exa-key', $resolver->resolve(SecretCatalog::EXA_API_KEY, null));
    }

    public function testBlankPlatformKeyResolvesToNull(): void
    {
        $repository = $this->createMock(CompanySecretRepository::class);
        $repository->method('findOneByCompanyAndName')->willReturn(null);
        $resolver = new SecretResolver($repository, new SecretEncryptor(self::KEY), [
            SecretCatalog::SERPAPI_API_KEY => '   ',
            SecretCatalog::APOLLO_API_KEY => null,
        ]);

        $this->assertNull($resolver->resolve(SecretCatalog::SERPAPI_API_KEY, new Company()));
        $this->assertNull($resolver->resolve(SecretCatalog::APOLLO_API_KEY));
        $this->assertNull($resolver->resolve('UNKNOWN_API_KEY'));
    }

    private function resolver(CompanySecretRepository $repository, SecretEncryptor $encryptor): SecretResolver
    {
        return new SecretResolver($repository, $encryptor, [
            SecretCatalog::OPENAI_API_KEY => 'platform-openai-key',
            SecretCatalog::SERPAPI_API_KEY => 'platform-serpapi-key',
            SecretCatalog::OPENROUTER_API_KEY => 'platform-openrouter-key',
            SecretCatalog::EXA_API_KEY => 'platform-exa-key',
            SecretCatalog::RESEND_API_KEY => 'platform-resend-key',
            SecretCatalog::APOLLO_API_KEY => 'platform-apollo-key',
        ]);
    }
}

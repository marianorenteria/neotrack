<?php

declare(strict_types=1);

namespace App\Tests\Tenant;

use App\Entity\Company;
use App\Entity\CompanyLeadFinderSettings;
use App\Entity\CompanySecret;
use App\Entity\User;
use App\Entity\ZohoCRM;
use App\LeadFinder\LeadFinderLeadType;
use App\Security\SecretCatalog;
use App\Security\SecretEncryptor;
use App\Service\SecretResolver;
use App\Tenant\TenantContext;
use App\Tenant\TenantRequestSubscriber;
use App\Tests\SchemaKernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

final class CompanyFilterTest extends SchemaKernelTestCase
{
    public function testFilterScopesTenantEntitiesAndLeavesCompaniesVisible(): void
    {
        [$alpha, $beta] = $this->seedTwoAgencies();

        $this->enableFilter($alpha->getId());

        $users = $this->entityManager->getRepository(User::class)->findAll();
        $settings = $this->entityManager->getRepository(CompanyLeadFinderSettings::class)->findAll();
        $zoho = $this->entityManager->getRepository(ZohoCRM::class)->findAll();
        $companies = $this->entityManager->getRepository(Company::class)->findAll();

        $this->assertCount(1, $users);
        $this->assertSame('alpha@example.com', $users[0]->getEmail());
        $this->assertCount(1, $settings);
        $this->assertSame($alpha->getId(), $settings[0]->getCompany()?->getId());
        $this->assertCount(1, $zoho);
        $this->assertSame($alpha->getId(), $zoho[0]->getCompany()?->getId());
        $this->assertCount(2, $companies);

        $this->entityManager->getFilters()->disable('company_filter');
        $this->assertCount(2, $this->entityManager->getRepository(User::class)->findAll());
    }

    public function testSubscriberScopesACompanyUser(): void
    {
        [$alpha] = $this->seedTwoAgencies();
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'alpha@example.com']);
        $this->authenticate($user);

        $this->subscriber()->onKernelRequest($this->requestEvent());

        $users = $this->entityManager->getRepository(User::class)->findAll();
        $this->assertCount(1, $users);
        $this->assertSame($alpha->getId(), $users[0]->getCompany()?->getId());
    }

    public function testPlatformAdminBypassesUntilSwitchingCompany(): void
    {
        [$alpha, $beta] = $this->seedTwoAgencies();
        $admin = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'alpha@example.com']);
        $admin->setRoles(['ROLE_ADMIN']);
        $this->entityManager->flush();
        $this->authenticate($admin);

        $this->subscriber()->onKernelRequest($this->requestEvent());
        $this->assertFalse($this->entityManager->getFilters()->isEnabled('company_filter'));
        $this->assertCount(2, $this->entityManager->getRepository(CompanyLeadFinderSettings::class)->findAll());

        $session = new Session(new MockArraySessionStorage());
        $session->set(TenantContext::SESSION_KEY, $beta->getId());
        $this->subscriber()->onKernelRequest($this->requestEvent($session));

        $settings = $this->entityManager->getRepository(CompanyLeadFinderSettings::class)->findAll();
        $this->assertCount(1, $settings);
        $this->assertSame($beta->getId(), $settings[0]->getCompany()?->getId());
    }

    public function testSecretResolverReadsTheAgencyKeyWhileAnotherTenantIsActive(): void
    {
        [$alpha, $beta] = $this->seedTwoAgencies();
        $encryptor = new SecretEncryptor('a2tra2tra2tra2tra2tra2tra2tra2tra2tra2tra2s=');
        $encrypted = $encryptor->encrypt('agency-exa-key');
        $secret = (new CompanySecret())
            ->setCompany($beta)
            ->setName(SecretCatalog::EXA_API_KEY)
            ->setCiphertext($encrypted->ciphertext)
            ->setNonce($encrypted->nonce)
            ->setLastFour('xkey');
        $this->entityManager->persist($secret);
        $this->entityManager->flush();

        $this->enableFilter($alpha->getId());

        $resolver = self::getContainer()->get(SecretResolver::class);
        $this->assertSame('agency-exa-key', $resolver->resolve(SecretCatalog::EXA_API_KEY, $beta));
        $this->assertTrue($this->entityManager->getFilters()->isEnabled('company_filter'));
        $this->assertCount(0, $this->entityManager->getRepository(CompanySecret::class)->findAll());
    }

    /**
     * @return array{Company, Company}
     */
    private function seedTwoAgencies(): array
    {
        $alpha = (new Company())->setName('Alpha');
        $beta = (new Company())->setName('Beta');
        $this->entityManager->persist($alpha);
        $this->entityManager->persist($beta);

        $this->entityManager->persist($this->user('alpha@example.com', $alpha));
        $this->entityManager->persist($this->user('beta@example.com', $beta));
        $this->entityManager->persist($this->settings($alpha));
        $this->entityManager->persist($this->settings($beta));
        $this->entityManager->persist($this->zoho($alpha));
        $this->entityManager->persist($this->zoho($beta));
        $this->entityManager->flush();

        return [$alpha, $beta];
    }

    private function user(string $email, Company $company): User
    {
        return (new User())
            ->setEmail($email)
            ->setRoles(['ROLE_USER'])
            ->setPassword('hashed')
            ->setCompany($company);
    }

    private function settings(Company $company): CompanyLeadFinderSettings
    {
        return (new CompanyLeadFinderSettings())
            ->setCompany($company)
            ->setEnabled(false)
            ->setLeadTypes([LeadFinderLeadType::Referrers->value]);
    }

    private function zoho(Company $company): ZohoCRM
    {
        return (new ZohoCRM())
            ->setCompany($company)
            ->setIsActive(false);
    }

    private function enableFilter(int $companyId): void
    {
        $filter = $this->entityManager->getFilters()->enable('company_filter');
        $filter->setParameter('company_id', $companyId);
    }

    private function authenticate(User $user): void
    {
        $tokens = self::getContainer()->get(TokenStorageInterface::class);
        $tokens->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
    }

    private function subscriber(): TenantRequestSubscriber
    {
        return self::getContainer()->get(TenantRequestSubscriber::class);
    }

    private function requestEvent(?Session $session = null): RequestEvent
    {
        $request = Request::create('/admin/dashboard');
        $request->setSession($session ?? new Session(new MockArraySessionStorage()));

        return new RequestEvent(self::$kernel, $request, HttpKernelInterface::MAIN_REQUEST);
    }
}

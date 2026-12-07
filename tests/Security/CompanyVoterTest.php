<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\Company;
use App\Entity\CompanyLeadFinderSettings;
use App\Entity\User;
use App\Security\CompanyVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class CompanyVoterTest extends TestCase
{
    private CompanyVoter $voter;

    protected function setUp(): void
    {
        $this->voter = new CompanyVoter();
    }

    public function testAgencyUserCanAccessOnlyTheirCompany(): void
    {
        $own = $this->company(1, 'Solo Baja');
        $other = $this->company(2, 'Other');
        $user = (new User())->setRoles(['ROLE_USER'])->setCompany($own);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->voter->vote($this->token($user), $own, [CompanyVoter::VIEW]));
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->voter->vote($this->token($user), $own, [CompanyVoter::EDIT]));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote($this->token($user), $other, [CompanyVoter::VIEW]));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote($this->token($user), $other, [CompanyVoter::EDIT]));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote($this->token($user), $own, [CompanyVoter::SWITCH]));
    }

    public function testPlatformAdminCanAccessAndSwitchAnyCompany(): void
    {
        $home = $this->company(1, 'Platform');
        $other = $this->company(2, 'Solo Baja');
        $admin = (new User())->setRoles(['ROLE_ADMIN'])->setCompany($home);
        $settings = (new CompanyLeadFinderSettings())->setCompany($other);

        $token = $this->token($admin);
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $other, [CompanyVoter::VIEW]));
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $other, [CompanyVoter::EDIT]));
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $settings, [CompanyVoter::VIEW]));
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->voter->vote($token, $other, [CompanyVoter::SWITCH]));
    }

    public function testAgencyUserCannotAccessAnotherCompanysSettings(): void
    {
        $own = $this->company(1, 'Solo Baja');
        $other = $this->company(2, 'Other');
        $user = (new User())->setRoles(['ROLE_USER'])->setCompany($own);
        $settings = (new CompanyLeadFinderSettings())->setCompany($other);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote($this->token($user), $settings, [CompanyVoter::EDIT]));
    }

    public function testAnonymousUserIsDenied(): void
    {
        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn(null);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote($token, $this->company(1, 'Solo Baja'), [CompanyVoter::VIEW]));
    }

    public function testUnsavedCompaniesDoNotMatch(): void
    {
        $user = (new User())->setRoles(['ROLE_USER'])->setCompany(new Company());

        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote($this->token($user), new Company(), [CompanyVoter::VIEW]));
    }

    private function company(int $id, string $name): Company
    {
        $company = (new Company())->setName($name);
        $idProperty = new \ReflectionProperty(Company::class, 'id');
        $idProperty->setValue($company, $id);

        return $company;
    }

    private function token(User $user): UsernamePasswordToken
    {
        return new UsernamePasswordToken($user, 'main', $user->getRoles());
    }
}

<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Company;
use App\Entity\User;
use App\Tenant\TenantAwareInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Agency users may only access their own company. ROLE_ADMIN (platform admin) may access any company
 * and is the only role allowed to switch the active tenant.
 *
 * @extends Voter<string, Company|TenantAwareInterface>
 */
final class CompanyVoter extends Voter
{
    public const VIEW = 'COMPANY_VIEW';
    public const EDIT = 'COMPANY_EDIT';
    public const SWITCH = 'COMPANY_SWITCH';

    protected function supports(string $attribute, mixed $subject): bool
    {
        if (!in_array($attribute, [self::VIEW, self::EDIT, self::SWITCH], true)) {
            return false;
        }

        return $subject instanceof Company || $subject instanceof TenantAwareInterface;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $platformAdmin = in_array('ROLE_ADMIN', $token->getRoleNames(), true);
        if ($attribute === self::SWITCH) {
            return $platformAdmin;
        }

        if ($platformAdmin) {
            return true;
        }

        $company = $subject instanceof Company ? $subject : $subject->getCompany();
        $userCompanyId = $user->getCompany()?->getId();
        $companyId = $company?->getId();

        return $userCompanyId !== null && $userCompanyId === $companyId;
    }
}

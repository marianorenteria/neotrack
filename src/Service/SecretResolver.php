<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Company;
use App\Repository\CompanySecretRepository;
use App\Security\SecretEncryptor;

/**
 * Resolves an API key for an agency: the agency's encrypted override when one is stored,
 * otherwise the platform value from the environment.
 */
final class SecretResolver
{
    /**
     * @param array<string, string|null> $platformSecrets
     */
    public function __construct(
        private CompanySecretRepository $secrets,
        private SecretEncryptor $encryptor,
        private array $platformSecrets = [],
    ) {
    }

    public function resolve(string $name, ?Company $company = null): ?string
    {
        if ($company !== null) {
            $secret = $this->secrets->findOneByCompanyAndName($company, $name);
            if ($secret !== null) {
                return $this->encryptor->decrypt($secret->getCiphertext(), $secret->getNonce());
            }
        }

        $platform = $this->platformSecrets[$name] ?? null;
        if (!is_string($platform)) {
            return null;
        }

        $platform = trim($platform);

        return $platform === '' ? null : $platform;
    }

    /**
     * @return list<string>
     */
    public function platformSecretNames(): array
    {
        return array_keys($this->platformSecrets);
    }
}

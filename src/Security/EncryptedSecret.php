<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Ciphertext produced by SecretEncryptor. This is not a service.
 */
final class EncryptedSecret
{
    public function __construct(
        public readonly string $ciphertext,
        public readonly string $nonce,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Encrypts agency API keys with sodium secretbox.
 * NEOTRACK_ENCRYPTION_KEY is a base64-encoded 32-byte key. An empty key still lets the app boot;
 * encrypt and decrypt fail with a clear error until the key is set.
 */
final class SecretEncryptor
{
    public function __construct(private string $keyMaterial)
    {
    }

    public function encrypt(string $plaintext): EncryptedSecret
    {
        if ($plaintext === '') {
            throw new \InvalidArgumentException('Cannot encrypt an empty secret.');
        }

        $key = $this->key();
        try {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $ciphertext = sodium_crypto_secretbox($plaintext, $nonce, $key);
        } finally {
            sodium_memzero($key);
        }

        return new EncryptedSecret(
            sodium_bin2base64($ciphertext, SODIUM_BASE64_VARIANT_ORIGINAL),
            sodium_bin2base64($nonce, SODIUM_BASE64_VARIANT_ORIGINAL),
        );
    }

    public function decrypt(string $ciphertext, string $nonce): string
    {
        $key = $this->key();
        try {
            $plaintext = sodium_crypto_secretbox_open(
                $this->decode($ciphertext),
                $this->decode($nonce),
                $key,
            );
        } finally {
            sodium_memzero($key);
        }

        if ($plaintext === false) {
            throw new \RuntimeException('Unable to decrypt the agency secret. Check NEOTRACK_ENCRYPTION_KEY.');
        }

        return $plaintext;
    }

    private function key(): string
    {
        $material = trim($this->keyMaterial);
        if ($material === '') {
            throw new \RuntimeException('NEOTRACK_ENCRYPTION_KEY is not set.');
        }

        try {
            $key = sodium_base642bin($material, SODIUM_BASE64_VARIANT_ORIGINAL);
        } catch (\SodiumException $exception) {
            throw new \RuntimeException('NEOTRACK_ENCRYPTION_KEY must be a base64-encoded 32-byte key.', 0, $exception);
        }

        if (strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new \RuntimeException('NEOTRACK_ENCRYPTION_KEY must decode to exactly 32 bytes.');
        }

        return $key;
    }

    private function decode(string $value): string
    {
        try {
            return sodium_base642bin($value, SODIUM_BASE64_VARIANT_ORIGINAL);
        } catch (\SodiumException $exception) {
            throw new \RuntimeException('Stored secret is not valid base64.', 0, $exception);
        }
    }
}

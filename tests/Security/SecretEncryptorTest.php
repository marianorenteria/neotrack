<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\SecretEncryptor;
use PHPUnit\Framework\TestCase;

final class SecretEncryptorTest extends TestCase
{
    private const KEY = 'a2tra2tra2tra2tra2tra2tra2tra2tra2tra2tra2s=';

    public function testRoundTripRestoresThePlaintext(): void
    {
        $encryptor = new SecretEncryptor(self::KEY);
        $encrypted = $encryptor->encrypt('sk-live-agency-key');

        $this->assertNotSame('sk-live-agency-key', $encrypted->ciphertext);
        $this->assertNotSame('', $encrypted->nonce);
        $this->assertSame('sk-live-agency-key', $encryptor->decrypt($encrypted->ciphertext, $encrypted->nonce));
    }

    public function testEachEncryptionUsesANewNonce(): void
    {
        $encryptor = new SecretEncryptor(self::KEY);
        $first = $encryptor->encrypt('same-value');
        $second = $encryptor->encrypt('same-value');

        $this->assertNotSame($first->nonce, $second->nonce);
        $this->assertNotSame($first->ciphertext, $second->ciphertext);
        $this->assertSame('same-value', $encryptor->decrypt($second->ciphertext, $second->nonce));
    }

    public function testTamperedCiphertextDoesNotDecrypt(): void
    {
        $encryptor = new SecretEncryptor(self::KEY);
        $encrypted = $encryptor->encrypt('sk-live-agency-key');
        $other = $encryptor->encrypt('sk-live-agency-key');

        $this->expectException(\RuntimeException::class);
        $encryptor->decrypt($encrypted->ciphertext, $other->nonce);
    }

    public function testMissingKeyFailsWhenUsed(): void
    {
        $encryptor = new SecretEncryptor('   ');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('NEOTRACK_ENCRYPTION_KEY');
        $encryptor->encrypt('secret');
    }

    public function testKeyMustBe32Bytes(): void
    {
        $encryptor = new SecretEncryptor(sodium_bin2base64('short', SODIUM_BASE64_VARIANT_ORIGINAL));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('32 bytes');
        $encryptor->encrypt('secret');
    }

    public function testEmptyPlaintextIsRejected(): void
    {
        $encryptor = new SecretEncryptor(self::KEY);

        $this->expectException(\InvalidArgumentException::class);
        $encryptor->encrypt('');
    }
}

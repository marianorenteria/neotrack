<?php

declare(strict_types=1);

namespace App\Tests\EventSubscriber;

use App\Entity\CompanySecret;
use App\EventSubscriber\CompanySecretEncryptSubscriber;
use App\Security\SecretEncryptor;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityPersistedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityUpdatedEvent;
use PHPUnit\Framework\TestCase;

final class CompanySecretEncryptSubscriberTest extends TestCase
{
    private const KEY = 'a2tra2tra2tra2tra2tra2tra2tra2tra2tra2tra2s=';

    public function testNewSecretIsStoredEncryptedAndMasked(): void
    {
        $encryptor = new SecretEncryptor(self::KEY);
        $subscriber = new CompanySecretEncryptSubscriber($encryptor);
        $secret = (new CompanySecret())->setPlainValue('  sk-live-agency-key  ');

        $subscriber->encryptNewSecret(new BeforeEntityPersistedEvent($secret));

        $this->assertNull($secret->getPlainValue());
        $this->assertSame('-key', $secret->getLastFour());
        $this->assertSame('••••••••-key', $secret->getMaskedValue());
        $this->assertNotSame('sk-live-agency-key', $secret->getCiphertext());
        $this->assertSame('sk-live-agency-key', $encryptor->decrypt($secret->getCiphertext(), $secret->getNonce()));
    }

    public function testShortSecretDoesNotRevealItselfInTheMask(): void
    {
        $subscriber = new CompanySecretEncryptSubscriber(new SecretEncryptor(self::KEY));
        $secret = (new CompanySecret())->setPlainValue('abcd');

        $subscriber->encryptNewSecret(new BeforeEntityPersistedEvent($secret));

        $this->assertSame('', $secret->getLastFour());
        $this->assertSame('••••••••', $secret->getMaskedValue());
    }

    public function testBlankEditKeepsTheStoredSecret(): void
    {
        $subscriber = new CompanySecretEncryptSubscriber(new SecretEncryptor(self::KEY));
        $secret = (new CompanySecret())
            ->setCiphertext('stored')
            ->setNonce('nonce')
            ->setPlainValue('   ');

        $subscriber->encryptUpdatedSecret(new BeforeEntityUpdatedEvent($secret));

        $this->assertSame('stored', $secret->getCiphertext());
        $this->assertSame('nonce', $secret->getNonce());
        $this->assertNull($secret->getPlainValue());
    }

    public function testCreatingWithoutAValueIsRejected(): void
    {
        $subscriber = new CompanySecretEncryptSubscriber(new SecretEncryptor(self::KEY));

        $this->expectException(\InvalidArgumentException::class);
        $subscriber->encryptNewSecret(new BeforeEntityPersistedEvent(new CompanySecret()));
    }
}
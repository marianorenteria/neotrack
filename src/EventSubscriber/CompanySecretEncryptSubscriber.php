<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Entity\CompanySecret;
use App\Security\SecretEncryptor;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityPersistedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityUpdatedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Replaces a submitted secret with ciphertext before it is flushed.
 * A blank value on edit keeps the stored secret. The plaintext is cleared from the entity immediately.
 */
final class CompanySecretEncryptSubscriber implements EventSubscriberInterface
{
    public function __construct(private SecretEncryptor $encryptor)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            BeforeEntityPersistedEvent::class => 'encryptNewSecret',
            BeforeEntityUpdatedEvent::class => 'encryptUpdatedSecret',
        ];
    }

    public function encryptNewSecret(BeforeEntityPersistedEvent $event): void
    {
        $entity = $event->getEntityInstance();
        if (!$entity instanceof CompanySecret) {
            return;
        }

        $plain = $this->readPlain($entity);
        if ($plain === null) {
            throw new \InvalidArgumentException('A secret value is required.');
        }

        $this->apply($entity, $plain);
    }

    public function encryptUpdatedSecret(BeforeEntityUpdatedEvent $event): void
    {
        $entity = $event->getEntityInstance();
        if (!$entity instanceof CompanySecret) {
            return;
        }

        $plain = $this->readPlain($entity);
        if ($plain === null) {
            return;
        }

        $this->apply($entity, $plain);
    }

    private function readPlain(CompanySecret $entity): ?string
    {
        $plain = trim((string) $entity->getPlainValue());
        $entity->setPlainValue(null);

        return $plain === '' ? null : $plain;
    }

    private function apply(CompanySecret $entity, string $plain): void
    {
        $encrypted = $this->encryptor->encrypt($plain);
        $entity->setCiphertext($encrypted->ciphertext);
        $entity->setNonce($encrypted->nonce);
        $entity->setLastFour(strlen($plain) > 4 ? substr($plain, -4) : '');
        $entity->touch();
    }
}

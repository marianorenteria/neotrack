<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CompanySecretRepository;
use App\Security\SecretCatalog;
use App\Tenant\TenantAwareInterface;
use App\Tenant\TenantAwareTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * An agency override for a platform API key.
 * The plaintext is accepted through plainValue and is never stored or rendered.
 * ciphertext and nonce are sodium secretbox output. lastFour is a display hint only,
 * and it is empty when the secret is four characters or shorter so the UI cannot show the whole value.
 */
#[ORM\Entity(repositoryClass: CompanySecretRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_company_secret_name', columns: ['company_id', 'name'])]
#[ORM\HasLifecycleCallbacks]
class CompanySecret implements TenantAwareInterface
{
    use TenantAwareTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\Choice(callback: [SecretCatalog::class, 'names'])]
    private string $name = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $ciphertext = '';

    #[ORM\Column(length: 255)]
    private string $nonce = '';

    #[ORM\Column(length: 4)]
    private string $lastFour = '';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    /**
     * Write-only form value. Not mapped to a column.
     */
    private ?string $plainValue = null;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCiphertext(): string
    {
        return $this->ciphertext;
    }

    public function setCiphertext(string $ciphertext): static
    {
        $this->ciphertext = $ciphertext;

        return $this;
    }

    public function getNonce(): string
    {
        return $this->nonce;
    }

    public function setNonce(string $nonce): static
    {
        $this->nonce = $nonce;

        return $this;
    }

    public function getLastFour(): string
    {
        return $this->lastFour;
    }

    public function setLastFour(string $lastFour): static
    {
        $this->lastFour = $lastFour;

        return $this;
    }

    public function getMaskedValue(): string
    {
        if ($this->lastFour === '') {
            return '••••••••';
        }

        return '••••••••'.$this->lastFour;
    }

    public function getPlainValue(): ?string
    {
        return $this->plainValue;
    }

    public function setPlainValue(?string $plainValue): static
    {
        $this->plainValue = $plainValue;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function touch(): static
    {
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    #[ORM\PreUpdate]
    public function onUpdate(): void
    {
        $this->touch();
    }

    public function __toString(): string
    {
        return $this->name !== '' ? $this->name : 'Secret';
    }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use App\LeadFinder\LeadFinderLeadType;
use App\Repository\CompanyLeadFinderSettingsRepository;
use App\Tenant\TenantAwareInterface;
use App\Tenant\TenantAwareTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Per-agency lead finder configuration. One row per company.
 * Markets, zones, and prompt overrides are stored for later search runs and are not used yet.
 */
#[ORM\Entity(repositoryClass: CompanyLeadFinderSettingsRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_company_lead_finder_settings', columns: ['company_id'])]
#[ORM\HasLifecycleCallbacks]
class CompanyLeadFinderSettings implements TenantAwareInterface
{
    use TenantAwareTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private bool $enabled = false;

    /**
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $leadTypes = [];

    /**
     * Geographic markets, for example "San Diego County, California".
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $markets = [];

    /**
     * Zones inside those markets. Placeholder until prospect search is implemented.
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $zones = [];

    /**
     * Optional replacement for the narrative qualification prompt (prompts/prospect-qualification.md in the POC).
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $qualificationPromptOverride = null;

    /**
     * Optional replacement for the structured qualification criteria (prompts/prospect-qualification-jev.md in the POC).
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $qualificationCriteriaOverride = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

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

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): static
    {
        $this->enabled = $enabled;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getLeadTypes(): array
    {
        return $this->leadTypes;
    }

    /**
     * @param list<string> $leadTypes
     */
    public function setLeadTypes(array $leadTypes): static
    {
        $allowed = LeadFinderLeadType::values();
        $normalized = [];
        foreach ($leadTypes as $leadType) {
            if (!is_string($leadType) || !in_array($leadType, $allowed, true)) {
                throw new \InvalidArgumentException(sprintf('Unknown lead type "%s".', is_scalar($leadType) ? (string) $leadType : get_debug_type($leadType)));
            }
            $normalized[$leadType] = $leadType;
        }

        $this->leadTypes = array_values($normalized);

        return $this;
    }

    public function searchesReferrers(): bool
    {
        return in_array(LeadFinderLeadType::Referrers->value, $this->leadTypes, true)
            || in_array(LeadFinderLeadType::Both->value, $this->leadTypes, true);
    }

    public function searchesBuyers(): bool
    {
        return in_array(LeadFinderLeadType::Buyers->value, $this->leadTypes, true)
            || in_array(LeadFinderLeadType::Both->value, $this->leadTypes, true);
    }

    /**
     * Referrers and buyers with the "both" choice expanded. Empty when nothing is selected.
     *
     * @return list<string>
     */
    public function activeAudiences(): array
    {
        $audiences = [];
        if ($this->searchesReferrers()) {
            $audiences[] = LeadFinderLeadType::Referrers->value;
        }
        if ($this->searchesBuyers()) {
            $audiences[] = LeadFinderLeadType::Buyers->value;
        }

        return $audiences;
    }

    /**
     * @return list<string>
     */
    public function getMarkets(): array
    {
        return $this->markets;
    }

    /**
     * @param array<int|string, mixed> $markets
     */
    public function setMarkets(array $markets): static
    {
        $this->markets = $this->normalizeList($markets);

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getZones(): array
    {
        return $this->zones;
    }

    /**
     * @param array<int|string, mixed> $zones
     */
    public function setZones(array $zones): static
    {
        $this->zones = $this->normalizeList($zones);

        return $this;
    }

    public function getQualificationPromptOverride(): ?string
    {
        return $this->qualificationPromptOverride;
    }

    public function setQualificationPromptOverride(?string $qualificationPromptOverride): static
    {
        $this->qualificationPromptOverride = $this->emptyToNull($qualificationPromptOverride);

        return $this;
    }

    public function getQualificationCriteriaOverride(): ?string
    {
        return $this->qualificationCriteriaOverride;
    }

    public function setQualificationCriteriaOverride(?string $qualificationCriteriaOverride): static
    {
        $this->qualificationCriteriaOverride = $this->emptyToNull($qualificationCriteriaOverride);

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

    #[ORM\PreUpdate]
    public function onUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return ($this->getCompany()?->getName() ?? 'Agency').' lead finder';
    }

    /**
     * @param array<int|string, mixed> $values
     *
     * @return list<string>
     */
    private function normalizeList(array $values): array
    {
        $normalized = [];
        foreach ($values as $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $value = trim((string) $value);
            if ($value !== '') {
                $normalized[$value] = $value;
            }
        }

        return array_values($normalized);
    }

    private function emptyToNull(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}

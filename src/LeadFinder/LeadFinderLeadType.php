<?php

declare(strict_types=1);

namespace App\LeadFinder;

/**
 * Audiences an agency's lead finder is allowed to search.
 * "both" means referrers and buyers.
 */
enum LeadFinderLeadType: string
{
    case Referrers = 'referrers';
    case Buyers = 'buyers';
    case Both = 'both';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function choices(): array
    {
        return [
            'Referrers' => self::Referrers->value,
            'Buyers' => self::Buyers->value,
            'Both' => self::Both->value,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Platform API keys an agency may override.
 * OpenRouter, Exa, Resend, and Apollo are the keys the Solo Baja POC actually reads.
 * OpenAI and SerpAPI are reserved so an agency can supply them before a later provider is wired up.
 */
final class SecretCatalog
{
    public const OPENAI_API_KEY = 'OPENAI_API_KEY';
    public const SERPAPI_API_KEY = 'SERPAPI_API_KEY';
    public const OPENROUTER_API_KEY = 'OPENROUTER_API_KEY';
    public const EXA_API_KEY = 'EXA_API_KEY';
    public const RESEND_API_KEY = 'RESEND_API_KEY';
    public const APOLLO_API_KEY = 'APOLLO_API_KEY';

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return [
            self::OPENAI_API_KEY,
            self::SERPAPI_API_KEY,
            self::OPENROUTER_API_KEY,
            self::EXA_API_KEY,
            self::RESEND_API_KEY,
            self::APOLLO_API_KEY,
        ];
    }
}

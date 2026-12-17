<?php

declare(strict_types=1);

namespace App\Enums;

enum SupportedLocale: string
{
    case En = 'en';
    case Fr = 'fr';

    /**
     * The supported locale for a language tag such as `fr-CA` or `en_US`, matched on its
     * primary language, or null when DOI Forge does not support that language.
     */
    public static function fromLanguageTag(?string $languageTag): ?self
    {
        if ($languageTag === null) {
            return null;
        }

        return self::tryFrom(strtolower(strtok($languageTag, '-_') ?: ''));
    }
}

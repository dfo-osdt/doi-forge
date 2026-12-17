<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\AuthProvider;

/**
 * A person as an identity provider describes them at sign-in, in DOI Forge's terms.
 * Each provider's adapter builds one, so the sign-in flow never reads provider claims.
 */
final readonly class ProviderIdentity
{
    public function __construct(
        public AuthProvider $provider,
        public string $providerId,
        public string $givenName,
        public string $surname,
        public string $email,
        public ?string $preferredLanguage,
        public ?string $tenantId,
        public bool $isGuest,
    ) {}
}

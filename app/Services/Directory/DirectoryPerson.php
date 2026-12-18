<?php

declare(strict_types=1);

namespace App\Services\Directory;

use App\Enums\AuthProvider;

/**
 * A person found in the institution's directory, who may not be a User yet.
 */
final readonly class DirectoryPerson
{
    public function __construct(
        public AuthProvider $provider,
        public string $providerId,
        public string $givenName,
        public string $surname,
        public string $email,
        public ?string $preferredLanguage = null,
        /** Null when the directory has no job title for the person. */
        public ?string $jobTitle = null,
    ) {}

    public function name(): string
    {
        return "{$this->givenName} {$this->surname}";
    }
}

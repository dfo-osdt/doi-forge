<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Services\Directory\DirectoryPerson;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A person found in the directory search on the Users index, and whether they are
 * already a User (design.md §11.2).
 */
#[MapName(SnakeCaseMapper::class)]
class DirectoryPersonData extends Data
{
    public function __construct(
        public string $providerId,
        public string $name,
        public string $email,
        /** Null when the directory has no job title for the person. */
        public ?string $jobTitle,
        /** The User this person already is, or null when they aren't a User yet. */
        public ?int $userId,
    ) {}

    public static function fromPerson(DirectoryPerson $person, ?int $userId): self
    {
        return new self(
            providerId: $person->providerId,
            name: $person->name(),
            email: $person->email,
            jobTitle: $person->jobTitle,
            userId: $userId,
        );
    }
}

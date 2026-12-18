<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Models\User;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * One row of the Users index, the list Administrators use for the six-month account
 * review (design.md §11.5, AC-02). Roles per Repository are added once Roles exist.
 */
#[MapName(SnakeCaseMapper::class)]
class UserSummaryData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public bool $isAdministrator,
        public bool $active,
        public bool $hasSignedIn,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_ATOM)]
        public ?CarbonImmutable $lastSignedInAt,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_ATOM)]
        public CarbonImmutable $createdAt,
        /** Null for a User created at their own first sign-in. */
        public ?string $addedByName,
    ) {}

    /**
     * Load `addedBy` on the User first, so a page of rows doesn't query it once a row.
     */
    public static function fromModel(User $user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            isAdministrator: $user->is_administrator,
            active: $user->active,
            hasSignedIn: $user->last_signed_in_at !== null,
            lastSignedInAt: $user->last_signed_in_at,
            createdAt: $user->created_at,
            addedByName: $user->addedBy?->name,
        );
    }
}

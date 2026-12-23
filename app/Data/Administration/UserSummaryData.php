<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Models\Repository;
use App\Models\User;
use App\Services\Roles\RoleAssignments;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * One row of the Users index, the list Administrators use for the six-month account
 * review.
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
        /** @var list<RoleDifferenceData> Empty when the User is a Submitter on every Repository and nothing else. */
        public array $roleDifferences,
    ) {}

    /**
     * Load `addedBy` on the User first, and pass every Repository and the Role assignments
     * of the whole page, so a page of rows doesn't query them once a row.
     *
     * @param  Collection<int, Repository>  $repositories
     */
    public static function fromModel(User $user, Collection $repositories, RoleAssignments $assignments): self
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
            roleDifferences: RoleDifferenceData::forUser($user, $repositories, $assignments),
        );
    }
}

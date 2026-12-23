<?php

declare(strict_types=1);

namespace App\Data\Auth;

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use App\Services\Roles\RoleAssignments;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The Roles a User holds on one Repository, as the User page and Account security list
 * them. `roles` is empty when they hold none there.
 */
#[MapName(SnakeCaseMapper::class)]
class RepositoryRolesData extends Data
{
    public function __construct(
        public string $dataciteRepositoryId,
        public string $nameEn,
        public string $nameFr,
        public bool $active,
        /** @var list<RepositoryRole> */
        public array $roles,
    ) {}

    /**
     * One entry for every Repository, active or not, by Repository ID.
     *
     * @return list<self>
     */
    public static function forUser(User $user): array
    {
        $assignments = RoleAssignments::of(collect([$user]));

        return array_values(Repository::query()
            ->orderBy('datacite_repository_id')
            ->get(['id', 'datacite_repository_id', 'name_en', 'name_fr', 'active'])
            ->map(fn (Repository $repository): self => new self(
                dataciteRepositoryId: $repository->datacite_repository_id,
                nameEn: $repository->name_en,
                nameFr: $repository->name_fr,
                active: $repository->active,
                roles: $assignments->rolesOn($repository, $user),
            ))
            ->all());
    }
}

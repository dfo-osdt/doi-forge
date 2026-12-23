<?php

declare(strict_types=1);

namespace App\Data\Auth;

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Support\Facades\DB;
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
     * One entry for every Repository, active or not, by Repository ID. It reads the
     * assignments directly because Spatie's `roles` relation covers one Repository at a
     * time.
     *
     * @return list<self>
     */
    public static function forUser(User $user): array
    {
        $roleNames = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', $user->getMorphClass())
            ->where('model_has_roles.model_id', $user->id)
            ->get(['model_has_roles.repository_id', 'roles.name'])
            ->groupBy('repository_id');

        return array_values(Repository::query()
            ->orderBy('datacite_repository_id')
            ->get(['id', 'datacite_repository_id', 'name_en', 'name_fr', 'active'])
            ->map(fn (Repository $repository): self => new self(
                dataciteRepositoryId: $repository->datacite_repository_id,
                nameEn: $repository->name_en,
                nameFr: $repository->name_fr,
                active: $repository->active,
                roles: array_values(array_filter(
                    RepositoryRole::cases(),
                    fn (RepositoryRole $role): bool => $roleNames->get($repository->id)?->contains('name', $role->value) ?? false,
                )),
            ))
            ->all());
    }
}

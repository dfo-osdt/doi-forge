<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A User who holds a Role on a Repository, as the Repository page lists them. A
 * deactivated User keeps their Roles, so they are listed too.
 */
#[MapName(SnakeCaseMapper::class)]
class RoleHolderData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $active,
    ) {}

    /**
     * The Users who hold the Role on the Repository, by name. It reads the assignments
     * directly because Spatie's `role` scope depends on the Repository set for the request.
     *
     * @return list<self>
     */
    public static function forRepository(Repository $repository, RepositoryRole $role): array
    {
        return array_values(User::query()
            ->join('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', (new User)->getMorphClass())
            ->where('model_has_roles.repository_id', $repository->id)
            ->where('roles.name', $role->value)
            ->orderBy('users.first_name')
            ->orderBy('users.last_name')
            ->orderBy('users.id')
            ->get(['users.id', 'users.first_name', 'users.last_name', 'users.active'])
            ->map(fn (User $user): self => new self(
                id: $user->id,
                name: $user->name,
                active: $user->active,
            ))
            ->all());
    }
}

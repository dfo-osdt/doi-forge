<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An Editor or Approver of a Repository, as the Repository page lists them. A deactivated
 * User keeps their Roles, so they are listed too.
 */
#[MapName(SnakeCaseMapper::class)]
class RoleHolderData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $active,
        /** @var list<RepositoryRole> Editor, Approver or both. */
        public array $roles,
    ) {}

    /**
     * The Repository's Approvers by name, then its other Editors by name. Submitters
     * aren't listed, because nearly every User is one. It reads the assignments directly
     * because Spatie's `roles` relation depends on the Repository set for the request.
     *
     * @return list<self>
     */
    public static function forRepository(Repository $repository): array
    {
        $listedRoles = [RepositoryRole::Editor, RepositoryRole::Approver];

        $roleNames = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', (new User)->getMorphClass())
            ->where('model_has_roles.repository_id', $repository->id)
            ->whereIn('roles.name', $listedRoles)
            ->get(['model_has_roles.model_id', 'roles.name'])
            ->groupBy('model_id');

        [$approvers, $otherEditors] = User::query()
            ->whereKey($roleNames->keys())
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->orderBy('id')
            ->get(['id', 'first_name', 'last_name', 'active'])
            ->map(fn (User $user): self => new self(
                id: $user->id,
                name: $user->name,
                active: $user->active,
                roles: array_values(array_filter(
                    $listedRoles,
                    fn (RepositoryRole $role): bool => $roleNames->get($user->id)?->contains('name', $role->value) ?? false,
                )),
            ))
            ->partition(fn (self $holder): bool => in_array(RepositoryRole::Approver, $holder->roles, true));

        return [...$approvers->values()->all(), ...$otherEditors->values()->all()];
    }
}

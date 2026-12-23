<?php

declare(strict_types=1);

namespace App\Services\Roles;

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The Roles some Users hold on every Repository, read in one query. It reads the
 * assignments directly because Spatie's `roles` relation covers one Repository at a time.
 */
final readonly class RoleAssignments
{
    /**
     * @param  array<int, array<int, list<string>>>  $roleNames  Role names by User ID, then Repository ID.
     */
    private function __construct(private array $roleNames) {}

    /**
     * @param  Collection<int, User>  $users
     */
    public static function of(Collection $users): self
    {
        $roleNames = [];

        $assignments = self::query()
            ->whereIn('model_has_roles.model_id', $users->pluck('id'))
            ->get(['model_has_roles.model_id', 'model_has_roles.repository_id', 'roles.name']);

        foreach ($assignments as $assignment) {
            $roleNames[$assignment->model_id][$assignment->repository_id][] = $assignment->name;
        }

        return new self($roleNames);
    }

    /**
     * Every User's Role assignments on every Repository, joined to the Role's name.
     */
    public static function query(): Builder
    {
        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', (new User)->getMorphClass());
    }

    /**
     * The Roles the User holds on the Repository, always in the same order.
     *
     * @return list<RepositoryRole>
     */
    public function rolesOn(Repository $repository, User $user): array
    {
        $held = $this->roleNames[$user->id][$repository->id] ?? [];

        return array_values(array_filter(
            RepositoryRole::cases(),
            fn (RepositoryRole $role): bool => in_array($role->value, $held, true),
        ));
    }
}

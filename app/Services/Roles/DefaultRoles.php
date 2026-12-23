<?php

declare(strict_types=1);

namespace App\Services\Roles;

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Makes every User a Submitter on every Repository by default (ADR-0011), including
 * inactive Repositories and deactivated Users. Call these only for a User or Repository
 * that was just created, so a Submitter Role an Administrator removed never comes back.
 * Nothing is logged: a default follows from when the User and the Repository were added.
 */
final readonly class DefaultRoles
{
    private const int INSERT_CHUNK_SIZE = 500;

    /**
     * Make a User who was just created a Submitter on every Repository. Call it in the
     * transaction that creates them.
     */
    public function grantToNewUser(User $user): void
    {
        $submitter = $this->lockSubmitterRole();

        $this->insert($submitter, Repository::query()->pluck('id')
            ->map(fn (int $repositoryId): array => ['user_id' => $user->id, 'repository_id' => $repositoryId])
            ->all());
    }

    /**
     * Make every User a Submitter on a Repository that was just added. Call it in the
     * transaction that adds it.
     */
    public function grantOnNewRepository(Repository $repository): void
    {
        $submitter = $this->lockSubmitterRole();

        $this->insert($submitter, User::query()->pluck('id')
            ->map(fn (int $userId): array => ['user_id' => $userId, 'repository_id' => $repository->id])
            ->all());
    }

    /**
     * Lock the Submitter Role until the transaction ends. A User and a Repository created
     * at the same moment can't see each other; the lock makes the second one wait for the
     * first, so that pair isn't missed.
     */
    private function lockSubmitterRole(): Role
    {
        return Role::query()
            ->where('name', RepositoryRole::Submitter->value)
            ->lockForUpdate()
            ->sole();
    }

    /**
     * @param  array<int, array{user_id: int, repository_id: int}>  $grants
     */
    private function insert(Role $role, array $grants): void
    {
        $userMorphClass = (new User)->getMorphClass();

        foreach (array_chunk($grants, self::INSERT_CHUNK_SIZE) as $chunk) {
            DB::table('model_has_roles')->insert(array_map(fn (array $grant): array => [
                'role_id' => $role->id,
                'model_type' => $userMorphClass,
                'model_id' => $grant['user_id'],
                'repository_id' => $grant['repository_id'],
            ], $chunk));
        }
    }
}

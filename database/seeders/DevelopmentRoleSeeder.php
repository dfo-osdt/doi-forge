<?php

namespace Database\Seeders;

use App\Enums\AuthProvider;
use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds a User for each Role other than the default, and one holding two, with the same
 * Roles on every Repository. They aren't Submitters, so each shows what its Role alone
 * allows; every other seeded User is a Submitter by default.
 */
class DevelopmentRoleSeeder extends Seeder
{
    /**
     * Run the database seeds, after the Users and Repositories are seeded.
     */
    public function run(): void
    {
        $this->seedRoles('00000000-0000-4000-8000-000000000006', [RepositoryRole::Editor]);
        $this->seedRoles('00000000-0000-4000-8000-000000000007', [RepositoryRole::Approver]);
        $this->seedRoles('00000000-0000-4000-8000-000000000008', [RepositoryRole::Editor, RepositoryRole::Approver]);
    }

    /**
     * @param  list<RepositoryRole>  $roles
     */
    private function seedRoles(string $authProviderId, array $roles): void
    {
        $user = User::query()
            ->where('auth_provider', AuthProvider::Entra)
            ->where('auth_provider_id', $authProviderId)
            ->sole();

        foreach (Repository::query()->get() as $repository) {
            runOnAnotherTeam($repository, $user, fn (): User => $user->syncRoles($roles));
        }
    }
}

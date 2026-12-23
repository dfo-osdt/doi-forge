<?php

namespace Database\Seeders;

use App\Enums\AuthProvider;
use App\Models\User;
use App\Services\Roles\DefaultRoles;
use Illuminate\Database\Seeder;

/**
 * Seeds the fixed set of Users offered by local "Sign in as…". Their fake Entra object
 * IDs are stable, so re-seeding updates the same Users instead of adding new ones.
 */
class DevelopmentUserSeeder extends Seeder
{
    public function __construct(private readonly DefaultRoles $defaultRoles) {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedUser('00000000-0000-4000-8000-000000000001', 'Ada', 'Administrator', isAdministrator: true);
        $this->seedUser('00000000-0000-4000-8000-000000000002', 'Dana', 'Deactivated', active: false);
        $this->seedUser('00000000-0000-4000-8000-000000000003', 'Nico', 'Never-Signed-In', hasSignedIn: false);
        $this->seedUser('00000000-0000-4000-8000-000000000004', 'Olivia', 'Ordinary');
        $this->seedUser('00000000-0000-4000-8000-000000000005', 'Omar', 'Ordinary', locale: 'fr');
        $this->seedUser('00000000-0000-4000-8000-000000000006', 'Erin', 'Editor');
        $this->seedUser('00000000-0000-4000-8000-000000000007', 'Avery', 'Approver');
        $this->seedUser('00000000-0000-4000-8000-000000000008', 'Tara', 'Two-Roles');
    }

    private function seedUser(
        string $authProviderId,
        string $firstName,
        string $lastName,
        bool $isAdministrator = false,
        bool $active = true,
        bool $hasSignedIn = true,
        string $locale = 'en',
    ): void {
        $user = User::query()->updateOrCreate(
            ['auth_provider' => AuthProvider::Entra, 'auth_provider_id' => $authProviderId],
            [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => strtolower("{$firstName}.{$lastName}@example.com"),
                'locale' => $locale,
            ],
        );
        $user->forceFill([
            'is_administrator' => $isAdministrator,
            'active' => $active,
            'last_signed_in_at' => $hasSignedIn ? now()->subDay() : null,
        ])->save();

        if ($user->wasRecentlyCreated) {
            $this->defaultRoles->grantToNewUser($user);
        }
    }
}

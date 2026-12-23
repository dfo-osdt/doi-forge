<?php

use App\Data\Auth\RepositoryRolesData;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

/**
 * The User's Roles by Repository ID.
 *
 * @return array<string, list<string>>
 */
function seededRoles(string $firstName): array
{
    return collect(RepositoryRolesData::forUser(User::query()->where('first_name', $firstName)->sole()))
        ->mapWithKeys(fn (RepositoryRolesData $repositoryRoles): array => [
            $repositoryRoles->dataciteRepositoryId => array_column($repositoryRoles->roles, 'value'),
        ])
        ->all();
}

test('the development seeder covers each Role on each Repository, and re-running it changes nothing', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(seededRoles('Olivia'))->toBe(['FORGE.INACTIVE' => ['submitter'], 'FORGE.SAMPLE' => ['submitter']])
        ->and(seededRoles('Dana'))->toBe(['FORGE.INACTIVE' => ['submitter'], 'FORGE.SAMPLE' => ['submitter']])
        ->and(seededRoles('Erin'))->toBe(['FORGE.INACTIVE' => ['editor'], 'FORGE.SAMPLE' => ['editor']])
        ->and(seededRoles('Avery'))->toBe(['FORGE.INACTIVE' => ['approver'], 'FORGE.SAMPLE' => ['approver']])
        ->and(seededRoles('Tara'))->toBe(['FORGE.INACTIVE' => ['editor', 'approver'], 'FORGE.SAMPLE' => ['editor', 'approver']]);
});

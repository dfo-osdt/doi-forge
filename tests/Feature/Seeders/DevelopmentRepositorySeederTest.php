<?php

use App\Models\Repository;
use Database\Seeders\DevelopmentRepositorySeeder;

test('the development seeder creates an active and an inactive Repository, and re-running it keeps the same ones', function (): void {
    $this->seed(DevelopmentRepositorySeeder::class);
    $this->seed(DevelopmentRepositorySeeder::class);

    expect(Repository::query()->orderBy('id')->pluck('active', 'datacite_repository_id')->all())
        ->toBe(['FORGE.SAMPLE' => true, 'FORGE.INACTIVE' => false]);
});

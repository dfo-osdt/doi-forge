<?php

use App\Models\Repository;
use Database\Seeders\DevelopmentRepositorySeeder;

test('the development seeder creates a sample Repository, and re-running it keeps the same one', function (): void {
    $this->seed(DevelopmentRepositorySeeder::class);
    $this->seed(DevelopmentRepositorySeeder::class);

    expect(Repository::query()->sole())
        ->datacite_repository_id->toBe('FORGE.SAMPLE')
        ->active->toBeTrue();
});

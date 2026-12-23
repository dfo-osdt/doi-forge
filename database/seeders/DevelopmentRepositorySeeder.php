<?php

namespace Database\Seeders;

use App\Models\Repository;
use Illuminate\Database\Seeder;

/**
 * Seeds a sample Repository for local development, so pages that need one have one
 * without adding it from DataCite. Its password is a placeholder that DataCite would
 * refuse. Re-seeding updates the same Repository instead of adding a new one.
 */
class DevelopmentRepositorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Repository::query()->updateOrCreate(
            ['datacite_repository_id' => 'FORGE.SAMPLE'],
            [
                'datacite_prefix' => '10.80000',
                'name_en' => 'Sample Repository',
                'name_fr' => "Dépôt d'exemple",
                'datacite_password' => 'not-a-real-datacite-password',
            ],
        );
    }
}

<?php

namespace Database\Seeders;

use App\Models\Repository;
use App\Services\Roles\DefaultRoles;
use Illuminate\Database\Seeder;

/**
 * Seeds an active and an inactive sample Repository for local development, so pages that
 * need one have one without adding it from DataCite. Their password is a placeholder that
 * DataCite would refuse. Re-seeding updates the same Repositories instead of adding new
 * ones.
 */
class DevelopmentRepositorySeeder extends Seeder
{
    public function __construct(private readonly DefaultRoles $defaultRoles) {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedRepository('FORGE.SAMPLE', '10.80000', 'Sample Repository', "Dépôt d'exemple");
        $this->seedRepository('FORGE.INACTIVE', '10.80001', 'Inactive Repository', 'Dépôt inactif', active: false);
    }

    private function seedRepository(string $repositoryId, string $prefix, string $nameEn, string $nameFr, bool $active = true): void
    {
        $repository = Repository::query()->updateOrCreate(
            ['datacite_repository_id' => $repositoryId],
            [
                'datacite_prefix' => $prefix,
                'name_en' => $nameEn,
                'name_fr' => $nameFr,
                'datacite_password' => 'not-a-real-datacite-password',
            ],
        );
        $repository->forceFill(['active' => $active])->save();

        if ($repository->wasRecentlyCreated) {
            $this->defaultRoles->grantOnNewRepository($repository);
        }
    }
}

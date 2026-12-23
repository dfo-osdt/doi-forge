<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            DB::transaction(fn () => $this->call([DevelopmentUserSeeder::class, DevelopmentRepositorySeeder::class, DevelopmentRoleSeeder::class]));
        }
    }
}

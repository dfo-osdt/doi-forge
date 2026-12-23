<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One-off backfill: every User who existed before Roles becomes a Submitter on every
 * Repository that existed then, as new Users and Repositories do from now on. A single
 * entry in the `role` activity log, which never expires, keeps its date on record. With
 * nothing to give, as on a new installation, it writes no entry.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $submitterId = DB::table('roles')->where('name', 'submitter')->value('id');
            $userIds = DB::table('users')->pluck('id');
            $repositoryIds = DB::table('repositories')->pluck('id');

            if ($userIds->isEmpty() || $repositoryIds->isEmpty()) {
                return;
            }

            foreach ($repositoryIds as $repositoryId) {
                foreach ($userIds->chunk(500) as $chunk) {
                    DB::table('model_has_roles')->insertOrIgnore($chunk->map(fn (int $userId): array => [
                        'role_id' => $submitterId,
                        'model_type' => User::class,
                        'model_id' => $userId,
                        'repository_id' => $repositoryId,
                    ])->values()->all());
                }
            }

            activity('role')
                ->withProperties(['users' => $userIds->count(), 'repositories' => $repositoryIds->count()])
                ->event('submitter_backfilled')
                ->log('submitter_backfilled');
        });
    }

    /**
     * The Roles go when the tables from the previous migration are dropped.
     */
    public function down(): void
    {
        //
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Emails keep the letter case the identity provider sends, but two Users can't hold the
 * same email in different cases.
 *
 * Laravel can't recreate this index when SQLite rebuilds the table, so a later migration
 * that changes a `users` column must drop it first and create it again afterwards.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('create unique index users_email_lower_unique on users (lower(email))');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('drop index users_email_lower_unique');

        Schema::table('users', function (Blueprint $table) {
            $table->unique('email');
        });
    }
};

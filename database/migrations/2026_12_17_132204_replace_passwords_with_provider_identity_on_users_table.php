<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DOI Forge has no local passwords (ADR-0014): a User is identified by their identity
 * provider and that provider's user ID.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'password',
                'remember_token',
                'email_verified_at',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
            ]);
        });

        Schema::dropIfExists('password_reset_tokens');

        Schema::table('users', function (Blueprint $table) {
            $table->string('auth_provider')->nullable()->after('email');
            $table->string('auth_provider_id')->nullable()->after('auth_provider');
            $table->boolean('is_administrator')->default(false)->after('active');
            $table->timestamp('last_signed_in_at')->nullable()->after('is_administrator');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('auth_provider')->nullable(false)->change();
            $table->string('auth_provider_id')->nullable(false)->change();
            $table->unique(['auth_provider', 'auth_provider_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['auth_provider', 'auth_provider_id']);
            $table->dropColumn(['auth_provider', 'auth_provider_id', 'is_administrator', 'last_signed_in_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->default('');
            $table->rememberToken();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }
};

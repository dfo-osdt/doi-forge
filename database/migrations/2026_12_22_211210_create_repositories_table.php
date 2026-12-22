<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The DataCite Repositories DOI Forge governs. The Repository ID is stored as DataCite's
 * symbol, always in capitals, so the unique index catches the same ID in another case.
 * Neither the Repository ID nor the Prefix changes once a Repository is added.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('repositories', function (Blueprint $table) {
            $table->id();
            $table->string('name_en');
            $table->string('name_fr');
            $table->string('datacite_repository_id')->unique();
            $table->string('datacite_prefix')->unique();
            $table->text('datacite_password');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repositories');
    }
};

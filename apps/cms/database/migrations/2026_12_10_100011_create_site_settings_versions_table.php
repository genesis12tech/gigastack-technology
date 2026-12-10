<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site settings versions (FR-C15): history, restore, and the published one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->unsignedInteger('version')->unique();
            $table->json('data');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings_versions');
    }
};

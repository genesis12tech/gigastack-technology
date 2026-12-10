<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per publish (FR-C10): the published payload, append-only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_revisions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulidMorphs('revisionable');
            $table->unsignedInteger('revision');
            $table->json('payload');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['revisionable_type', 'revisionable_id', 'revision'], 'content_revisions_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_revisions');
    }
};

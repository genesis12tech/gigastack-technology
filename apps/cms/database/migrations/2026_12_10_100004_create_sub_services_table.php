<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sub-services (FR-C05) under their pillar service; slugs are unique within a service.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_services', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('service_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 120);
            $table->string('title');
            $table->string('layout', 20)->default('sections');
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->json('draft');
            $table->json('published')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['service_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_services');
    }
};

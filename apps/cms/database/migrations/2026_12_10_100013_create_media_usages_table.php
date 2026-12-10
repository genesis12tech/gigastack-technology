<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a media asset is used (FR-C08): one row per item and field.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_usages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('media_asset_id')->constrained()->cascadeOnDelete();
            $table->ulidMorphs('usable');
            $table->string('field', 120);
            $table->timestamps();
            $table->unique(['media_asset_id', 'usable_type', 'usable_id', 'field'], 'media_usages_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_usages');
    }
};

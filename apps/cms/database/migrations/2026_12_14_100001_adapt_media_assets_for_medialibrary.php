<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The media library keeps files in spatie's media table (FR-C08), so assets no longer hold a disk
 * and path. A usage records whether it comes from the draft or the published payload, so removal can
 * be refused while published content uses an image.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_assets', function (Blueprint $table) {
            $table->dropColumn(['disk', 'path']);
        });

        Schema::table('media_usages', function (Blueprint $table) {
            $table->string('state', 10)->default('draft')->after('field');
        });

        // The new index also starts with media_asset_id, so the foreign key keeps an index throughout.
        Schema::table('media_usages', function (Blueprint $table) {
            $table->unique(['media_asset_id', 'usable_type', 'usable_id', 'field', 'state'], 'media_usages_unique_state');
        });

        Schema::table('media_usages', function (Blueprint $table) {
            $table->dropUnique('media_usages_unique');
        });
    }

    public function down(): void
    {
        Schema::table('media_usages', function (Blueprint $table) {
            $table->unique(['media_asset_id', 'usable_type', 'usable_id', 'field'], 'media_usages_unique');
        });

        Schema::table('media_usages', function (Blueprint $table) {
            $table->dropUnique('media_usages_unique_state');
            $table->dropColumn('state');
        });

        Schema::table('media_assets', function (Blueprint $table) {
            $table->string('disk', 40)->default('public')->after('id');
            $table->string('path', 500)->after('disk');
        });
    }
};

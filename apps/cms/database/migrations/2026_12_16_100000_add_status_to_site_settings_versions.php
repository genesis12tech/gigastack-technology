<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Site settings versions get a status (FR-C15): one draft, one published, the rest archived.
 * draft_key is 'draft' on the draft row only, so the unique index allows one draft on MySQL and MariaDB.
 * public holds the contract Settings and Navigation payloads built when a version is published.
 * revision counts draft saves, so a stale save can be refused.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings_versions', function (Blueprint $table) {
            $table->string('status', 16)->default('archived')->after('version')->index();
            $table->string('draft_key', 16)->nullable()->unique()->after('status');
            $table->unsignedInteger('revision')->default(0)->after('draft_key');
            $table->json('public')->nullable()->after('data');
        });

        $newest = DB::table('site_settings_versions')->orderByDesc('version')->value('id');
        if ($newest !== null) {
            DB::table('site_settings_versions')->where('id', $newest)->update(['status' => 'published']);
        }
    }

    public function down(): void
    {
        Schema::table('site_settings_versions', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropUnique(['draft_key']);
            $table->dropColumn(['status', 'draft_key', 'revision', 'public']);
        });
    }
};

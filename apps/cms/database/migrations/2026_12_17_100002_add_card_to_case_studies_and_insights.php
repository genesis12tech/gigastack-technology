<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The list card's own copy (FR-A01): a case study's card eyebrow, summary and image, an insight's card image.
 * They exist in no detail payload; when absent the card falls back to the detail payload.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['case_studies', 'insights'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->json('card')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['case_studies', 'insights'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('card');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The contract and EnquiryRequest allow an Idempotency-Key of 255 characters; the column held 100 (FR-A04).
 * The unique index stays: change() alters the column in place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('idempotency_key', 255)->change();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('idempotency_key', 100)->change();
        });
    }
};

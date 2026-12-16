<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * API clients (FR-A03): the machine callers that hold Sanctum tokens. Their keys are ULIDs, so the token
 * table's tokenable_id, created as an integer for users' default keys, becomes a ULID column too.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_clients', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->char('tokenable_id', 26)->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_clients');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Leads (FR-C12) from POST /enquiries; field lengths as EnquiryRequest.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('reference', 20)->unique();
            $table->string('status', 20)->default('new')->index();
            $table->string('name');
            $table->string('email');
            $table->string('company')->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('city')->nullable();
            $table->string('budget', 20)->nullable();
            $table->string('service', 40)->index();
            $table->text('message');
            $table->string('source_page', 500)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};

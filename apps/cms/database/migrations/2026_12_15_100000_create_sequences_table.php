<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Lead references (FR-C12) come from a locked counter row, and leads gain what the inbox, detail and
| email notice need: when the status last changed, and whether the notification email is failing.
| A note carries the key of the save that added it, so a retried save adds it once.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sequences', function (Blueprint $table) {
            $table->string('name', 40)->primary();
            $table->unsignedBigInteger('value')->default(0);
            $table->timestamps();
        });

        DB::table('sequences')->insert(['name' => 'leads', 'value' => 0, 'created_at' => now(), 'updated_at' => now()]);

        Schema::table('leads', function (Blueprint $table) {
            $table->timestamp('status_changed_at')->nullable()->after('status');
            $table->timestamp('notification_failed_at')->nullable()->after('read_at');
        });

        Schema::table('lead_notes', function (Blueprint $table) {
            $table->string('client_key', 26)->nullable()->after('body');
            $table->unique(['lead_id', 'client_key']);
        });
    }

    public function down(): void
    {
        Schema::table('lead_notes', function (Blueprint $table) {
            $table->dropUnique(['lead_id', 'client_key']);
            $table->dropColumn('client_key');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['status_changed_at', 'notification_failed_at']);
        });

        Schema::dropIfExists('sequences');
    }
};

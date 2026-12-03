<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('session_attendance_logs', function (Blueprint $table) {
            $table->string('source')->default('app')->after('event_type');
            $table->string('event_hash')->nullable()->unique()->after('source');
            $table->string('zoom_registrant_id')->nullable()->after('event_hash');
            $table->json('raw_payload')->nullable()->after('join_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('session_attendance_logs', function (Blueprint $table) {
            $table->dropUnique('session_attendance_logs_event_hash_unique');
            $table->dropColumn(['source', 'event_hash', 'zoom_registrant_id', 'raw_payload']);
        });
    }
};
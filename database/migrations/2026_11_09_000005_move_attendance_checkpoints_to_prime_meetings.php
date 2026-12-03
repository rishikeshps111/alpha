<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasForeignKey = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'session_attendance_checkpoints')
            ->where('CONSTRAINT_NAME', 'session_attendance_checkpoints_session_id_foreign')
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();

        if ($hasForeignKey) {
            Schema::table('session_attendance_checkpoints', function (Blueprint $table) {
                $table->dropForeign('session_attendance_checkpoints_session_id_foreign');
            });
        }

        Schema::table('session_attendance_checkpoints', function (Blueprint $table) {
            $table->dropUnique('session_checkpoint_once');
            $table->dropColumn('session_id');
            $table->foreignId('prime_meeting_id')->after('id')->constrained('prime_meetings')->cascadeOnDelete();
            $table->unique(['prime_meeting_id', 'user_id', 'occurrence_date', 'checkpoint_time'], 'prime_meeting_checkpoint_once');
        });
    }

    public function down(): void
    {
        Schema::table('session_attendance_checkpoints', function (Blueprint $table) {
            $table->dropForeign(['prime_meeting_id']);
            $table->dropUnique('prime_meeting_checkpoint_once');
            $table->dropColumn('prime_meeting_id');
            $table->foreignId('session_id')->after('id')->constrained('sessions_schedule')->cascadeOnDelete();
            $table->unique(['session_id', 'user_id', 'occurrence_date', 'checkpoint_time'], 'session_checkpoint_once');
        });
    }
};

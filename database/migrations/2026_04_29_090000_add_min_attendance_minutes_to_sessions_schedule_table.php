<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sessions_schedule', function (Blueprint $table) {
            $table->unsignedInteger('min_attendance_minutes')->default(1)->after('to_time');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("UPDATE sessions_schedule SET min_attendance_minutes = GREATEST(1, FLOOR((TIME_TO_SEC(to_time) - TIME_TO_SEC(from_time)) / 60)) WHERE from_time IS NOT NULL AND to_time IS NOT NULL");
        }
    }

    public function down(): void
    {
        Schema::table('sessions_schedule', function (Blueprint $table) {
            $table->dropColumn('min_attendance_minutes');
        });
    }
};
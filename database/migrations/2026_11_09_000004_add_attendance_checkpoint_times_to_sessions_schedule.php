<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prime_meetings', function (Blueprint $table) {
            $table->json('attendance_checkpoint_times')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prime_meetings', function (Blueprint $table) {
            $table->dropColumn('attendance_checkpoint_times');
        });
    }
};

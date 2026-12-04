<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('lucky_draw_schedules', function (Blueprint $table) {
            $table->decimal('spin_speed_degrees_per_second', 6, 2)->default(73);
        });
    }

    public function down(): void
    {
        Schema::table('lucky_draw_schedules', function (Blueprint $table) {
            $table->dropColumn('spin_speed_degrees_per_second');
        });
    }
};

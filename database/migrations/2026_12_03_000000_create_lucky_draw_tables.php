<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lucky_draw_games', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('name');
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        DB::table('lucky_draw_games')->insert([
            ['id' => 1, 'name' => '200 PV Club', 'is_enabled' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => '300 PV Club', 'is_enabled' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('lucky_draw_schedules', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('game_id')->constrained('lucky_draw_games')->restrictOnDelete();
            $table->date('draw_date');
            $table->time('draw_time');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lucky_draw_schedules');
        Schema::dropIfExists('lucky_draw_games');
    }
};

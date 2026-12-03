<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_levels', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('number')->unique();
            $table->unsignedTinyInteger('passing_mark')->default(10);
            $table->json('questions')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
        foreach (range(1, 365) as $number) {
            DB::table('daily_levels')->insert(['number' => $number, 'passing_mark' => 10, 'is_active' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('daily_level_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('daily_level_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('level_number');
            $table->date('attempt_date');
            $table->json('questions');
            $table->json('answers');
            $table->unsignedTinyInteger('score');
            $table->unsignedTinyInteger('passing_mark');
            $table->boolean('passed');
            $table->timestamps();
            $table->unique(['user_id', 'attempt_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_level_attempts');
        Schema::dropIfExists('daily_levels');
    }
};

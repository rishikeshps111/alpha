<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('independent_alarm_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->time('alarm_time')->nullable();
            $table->string('title')->default('Daily Alarm');
            $table->timestamps();
        });
        Schema::table('prime_meetings', fn (Blueprint $table) => $table->time('animation_start_time')->nullable());
    }

    public function down(): void
    {
        Schema::table('prime_meetings', fn (Blueprint $table) => $table->dropColumn('animation_start_time'));
        Schema::dropIfExists('independent_alarm_settings');
    }
};

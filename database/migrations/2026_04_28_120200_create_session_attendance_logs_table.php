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
        Schema::create('session_attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('sessions_schedule')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->nullOnDelete();
            $table->enum('event_type', ['join', 'leave']);
            $table->timestamp('occurred_at');
            $table->text('join_url')->nullable();
            $table->timestamps();

            $table->index(['session_id', 'user_id', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('session_attendance_logs');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lucky_draw_participants', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('schedule_id')->constrained('lucky_draw_schedules')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('file_path');
            $table->string('original_filename');
            $table->string('status', 32)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['schedule_id', 'user_id']);
            $table->index(['schedule_id', 'status']);
        });

        Schema::table('lucky_draw_schedules', function (Blueprint $table) {
            $table->string('status', 32)->default('pending');
            $table->foreignId('winner_participant_id')->nullable()->constrained('lucky_draw_participants')->nullOnDelete();
            $table->json('wheel_segments')->nullable();
            $table->unsignedInteger('winning_segment_index')->nullable();
            $table->decimal('stop_angle_degrees', 8, 4)->nullable();
            $table->timestamp('finalized_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lucky_draw_schedules', function (Blueprint $table) {
            $table->dropConstrainedForeignId('winner_participant_id');
            $table->dropColumn(['status', 'wheel_segments', 'winning_segment_index', 'stop_angle_degrees', 'finalized_at']);
        });
        Schema::dropIfExists('lucky_draw_participants');
    }
};

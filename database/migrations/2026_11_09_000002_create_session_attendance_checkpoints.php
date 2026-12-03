<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('session_attendance_checkpoints', function (Blueprint $table) {
            $table->id(); $table->foreignId('session_id')->constrained('sessions_schedule')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->date('occurrence_date');
            $table->time('checkpoint_time'); $table->unsignedTinyInteger('percentage'); $table->timestamp('clicked_at'); $table->timestamps();
            $table->unique(['session_id','user_id','occurrence_date','checkpoint_time'], 'session_checkpoint_once');
        });
    }
    public function down(): void { Schema::dropIfExists('session_attendance_checkpoints'); }
};

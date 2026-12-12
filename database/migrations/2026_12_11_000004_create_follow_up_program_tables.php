<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('follow_up_program_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follow_up_hr_assignment_id')->unique()->constrained('follow_up_hr_assignments')->cascadeOnDelete();
            $table->timestamps();
        });
        Schema::create('follow_up_program_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follow_up_program_enrollment_id');
            $table->foreign('follow_up_program_enrollment_id', 'program_completion_enrollment_fk')
                ->references('id')->on('follow_up_program_enrollments')->cascadeOnDelete();
            $table->unsignedTinyInteger('day');
            $table->string('share_token', 64)->unique();
            $table->timestamps();
            $table->unique(['follow_up_program_enrollment_id', 'day'], 'program_enrollment_day_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_program_completions');
        Schema::dropIfExists('follow_up_program_enrollments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('follow_up_hr_team_pvs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follow_up_hr_id')->constrained('follow_up_hrs')->cascadeOnDelete();
            $table->foreignId('follow_up_hr_line_id')->unique()->constrained('follow_up_hr_lines')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();
        });
        Schema::create('follow_up_hr_team_pv_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follow_up_hr_team_pv_id')->constrained('follow_up_hr_team_pvs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('pv', 12, 2);
            $table->unique(['follow_up_hr_team_pv_id', 'user_id'], 'hr_team_pv_member_unique');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_hr_team_pv_members');
        Schema::dropIfExists('follow_up_hr_team_pvs');
    }
};

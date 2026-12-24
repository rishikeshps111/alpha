<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('follow_up_hr_assignments', function (Blueprint $table) {
            $table->unsignedTinyInteger('mark')->nullable();
        });

        DB::table('follow_up_hr_assignments')->update([
            'mark' => DB::raw('(SELECT completions.mark FROM follow_up_program_completions AS completions '
                .'INNER JOIN follow_up_program_enrollments AS enrollments '
                .'ON enrollments.id = completions.follow_up_program_enrollment_id '
                .'WHERE enrollments.follow_up_hr_assignment_id = follow_up_hr_assignments.id '
                .'AND completions.mark IS NOT NULL ORDER BY completions.day DESC LIMIT 1)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('follow_up_hr_assignments', function (Blueprint $table) {
            $table->dropColumn('mark');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('follow_up_hr_team_pv_members', function (Blueprint $table) {
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
        });

        DB::table('follow_up_hr_team_pv_members')->orderBy('id')->chunkById(500, function ($members): void {
            $records = DB::table('follow_up_hr_team_pvs')
                ->whereIn('id', $members->pluck('follow_up_hr_team_pv_id'))->get(['id', 'start_date', 'end_date'])->keyBy('id');
            foreach ($members as $member) {
                $record = $records->get($member->follow_up_hr_team_pv_id);
                if ($record) {
                    DB::table('follow_up_hr_team_pv_members')->where('id', $member->id)->update([
                        'start_date' => $record->start_date,
                        'end_date' => $record->end_date,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('follow_up_hr_team_pv_members', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date']);
        });
    }
};

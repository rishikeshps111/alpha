<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $lastId = 0;
        do {
            $participants = DB::table('lucky_draw_participants as participant')
                ->join('lucky_draw_schedules as schedule', 'schedule.id', '=', 'participant.schedule_id')
                ->where('participant.id', '>', $lastId)
                ->where('schedule.status', 'pending')
                ->orderBy('participant.id')
                ->limit(500)
                ->get(['participant.id', 'participant.schedule_id', 'participant.file_path']);

            foreach ($participants as $participant) {
                $lastId = $participant->id;
                if (preg_match('~^lucky-draw/([1-9][0-9]*)/~', $participant->file_path, $matches)
                    && (int) $matches[1] !== (int) $participant->schedule_id) {
                    DB::table('lucky_draw_participants')->where('id', $participant->id)->delete();
                }
            }
        } while ($participants->count() === 500);
    }

    public function down(): void
    {
        // Deleted copied entries cannot be reconstructed reliably.
    }
};

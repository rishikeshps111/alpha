<?php

namespace App\Services;

use App\Models\LuckyDrawSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class LuckyDrawEntrySharing
{
    public function backfillNewSchedule(LuckyDrawSchedule $schedule, ?CarbonImmutable $now = null): void
    {
        $now ??= CarbonImmutable::now('Asia/Kolkata');
        if ($schedule->status !== 'pending' || $schedule->scheduledAt()->lessThanOrEqualTo($now)) return;

        $sources = DB::table('lucky_draw_participants as participant')
            ->join('lucky_draw_schedules as source', 'source.id', '=', 'participant.schedule_id')
            ->whereDate('source.draw_date', $schedule->draw_date->format('Y-m-d'))
            ->where('source.id', '!=', $schedule->id)
            ->orderBy('participant.id')
            ->get(['participant.user_id', 'participant.file_path', 'participant.original_filename']);

        $seen = [];
        foreach ($sources as $source) {
            if (isset($seen[$source->user_id])) continue;
            $seen[$source->user_id] = true;
            $schedule->participants()->firstOrCreate(['user_id' => $source->user_id], [
                'file_path' => $source->file_path,
                'original_filename' => $source->original_filename,
                'status' => 'pending',
            ]);
        }
    }
}

<?php

namespace App\Services;

use App\Models\LuckyDrawSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class LuckyDrawFinalizer
{
    public function __construct(private LuckyDrawWheel $wheel) {}

    public function finalize(int $scheduleId, ?CarbonImmutable $at = null): ?LuckyDrawSchedule
    {
        $at ??= CarbonImmutable::now('Asia/Kolkata');

        return DB::transaction(function () use ($scheduleId, $at) {
            $schedule = LuckyDrawSchedule::query()->lockForUpdate()->find($scheduleId);
            if (! $schedule || $schedule->status !== 'pending' || $schedule->scheduledAt()->greaterThan($at)) return $schedule;

            $segments = $this->wheel->segments($schedule);
            $count = count($segments);
            $angle = $this->wheel->angleAt($schedule, $schedule->scheduledAt());
            $index = $this->wheel->indexAtArrow($angle, $count);
            $schedule->status = $count ? 'completed' : 'closed_no_winner';
            $schedule->wheel_segments = $segments;
            $schedule->winning_segment_index = $index;
            $schedule->winner_participant_id = $index === null ? null : $segments[$index]['participant_id'];
            $schedule->stop_angle_degrees = $index === null ? null : $angle;
            $schedule->finalized_at = $at;
            $schedule->save();

            return $schedule;
        }, 3);
    }

    public function finalizeDue(?CarbonImmutable $at = null): int
    {
        $at ??= CarbonImmutable::now('Asia/Kolkata');
        $count = 0;
        LuckyDrawSchedule::query()->where('status', 'pending')->whereDate('draw_date', '<=', $at->toDateString())
            ->orderBy('id')->chunkById(100, function ($schedules) use ($at, &$count) {
                foreach ($schedules as $schedule) {
                    if ($schedule->scheduledAt()->lessThanOrEqualTo($at)) {
                        $this->finalize($schedule->id, $at);
                        $count++;
                    }
                }
            });
        return $count;
    }
}

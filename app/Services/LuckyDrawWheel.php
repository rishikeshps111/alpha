<?php

namespace App\Services;

use App\Models\LuckyDrawSchedule;
use Carbon\CarbonImmutable;

class LuckyDrawWheel
{
    public const DEFAULT_SPEED_DEGREES_PER_SECOND = 73.0;

    public function speed(LuckyDrawSchedule $schedule): float
    {
        return (float) ($schedule->spin_speed_degrees_per_second ?? self::DEFAULT_SPEED_DEGREES_PER_SECOND);
    }

    public function segments(LuckyDrawSchedule $schedule): array
    {
        return $schedule->participants()->where('status', 'approved')->with('user')->orderBy('id')->get()
            ->values()->map(fn ($participant, $index) => [
                'index' => $index,
                'participant_id' => $participant->id,
                'user_id' => $participant->user_id,
                'name' => $participant->user?->name,
                'distributor_id' => $participant->user?->distributor_id,
            ])->all();
    }

    public function angleAt(LuckyDrawSchedule $schedule, CarbonImmutable $at): float
    {
        $phase = (hexdec(substr(hash_hmac('sha256', (string) $schedule->id, (string) config('app.key')), 0, 8)) % 360000) / 1000;
        $elapsedMilliseconds = max(0, $at->getTimestampMs() - $schedule->created_at->getTimestampMs());
        return round(fmod($phase + $elapsedMilliseconds * $this->speed($schedule) / 1000, 360), 4);
    }

    public function indexAtArrow(float $clockwiseAngle, int $segmentCount): ?int
    {
        if ($segmentCount < 1) return null;
        $width = 360 / $segmentCount;
        return (int) floor(fmod(360 - $clockwiseAngle + $width / 2, 360) / $width) % $segmentCount;
    }
}

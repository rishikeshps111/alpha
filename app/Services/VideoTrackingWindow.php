<?php
namespace App\Services;
use Carbon\CarbonImmutable;
class VideoTrackingWindow
{
    public const START_HOUR = 0;
    public function payload(): array
    {
        $now = CarbonImmutable::now('Asia/Kolkata');
        $start = $now->setTime(self::START_HOUR, 0);
        $end = $now->endOfDay();
        return ['timezone' => 'Asia/Kolkata', 'start_time' => '00:00:00', 'end_time' => '23:59:59',
            'starts_at' => $start->toIso8601String(), 'ends_at' => $end->toIso8601String(),
            'is_active' => $now->gte($start) && $now->lte($end), 'label' => 'Full day: 12 AM to 11:59:59 PM IST',
            'reporting_start_time' => '22:00:00', 'reporting_end_time' => '23:59:59',
            'is_reporting_time' => $now->hour >= 22];
    }
}

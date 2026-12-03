<?php
namespace App\Services;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
class AlarmNotificationPolicy
{
    public const MAX_DELAY_SECONDS = 300;
    public function expiresAt(CarbonInterface $at): CarbonImmutable {
        $scheduled=CarbonImmutable::instance($at)->timezone('Asia/Kolkata');
        return $scheduled->addSeconds(self::MAX_DELAY_SECONDS)->min($scheduled->addDay()->startOfDay());
    }
    public function data(int $alarmId,string $occurrenceId,CarbonInterface $at): array {
        $scheduled=CarbonImmutable::instance($at)->timezone('Asia/Kolkata');
        return ['alarm_id'=>$alarmId,'alarm_occurrence_id'=>$occurrenceId,'alarm_at'=>$scheduled->toIso8601String(),
            'expires_at'=>$this->expiresAt($scheduled)->toIso8601String(),'max_delay_seconds'=>self::MAX_DELAY_SECONDS,
            'ring_until_stopped'=>true,'stop_action'=>'STOP_ALARM','stop_action_label'=>'Stop Alarm',
            'alarm_channel_id'=>'alpha_alarms','screen'=>'independent_alarm'];
    }
}

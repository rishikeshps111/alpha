<?php
namespace App\Services;
use App\Models\SessionAttendanceCheckpoint;
use App\Models\PrimeMeeting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
class SessionCheckpointService {
    public const DEFAULT_TIMES=['19:50'];
    public function timesFor(PrimeMeeting $meeting): array {
        $times=collect($meeting->attendance_checkpoint_times ?? self::DEFAULT_TIMES)
            ->filter(fn($time)=>is_string($time) && preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/',$time))
            ->sort()->values()->take(1)->all();
        return $times ?: self::DEFAULT_TIMES;
    }
    public function eligible(User $user, CarbonImmutable $now): \Illuminate\Support\Collection {
        return PrimeMeeting::query()->where('is_general',true)->where('status',true)->whereNotNull('meeting_time')->get();
    }
    public function notificationKey(PrimeMeeting $meeting, CarbonImmutable $now): string
    {
        return 'prime-meeting-checkpoint:'.$meeting->id.':'.$now->toDateString().':'.$this->timesFor($meeting)[0];
    }
    public function state(User $user, PrimeMeeting $meeting, CarbonImmutable $now): array {
        $date = $now->toDateString();
        $percentage = (int) SessionAttendanceCheckpoint::where(['user_id'=>$user->id,'prime_meeting_id'=>$meeting->id,'occurrence_date'=>$date])->max('percentage');
        $time = $this->timesFor($meeting)[0];

        return [
            'prime_meeting_id' => $meeting->id,
            'date' => $date,
            'checkpoints' => [[
                'time_ist' => $time, 'percentage' => 100,
                'completed' => $percentage >= 100,
                'available' => $now->gte($now->setTimeFromTimeString($time)),
            ]],
            'attendance_percentage' => $percentage,
        ];
    }
    public function record(User $user, PrimeMeeting $meeting, string $time, CarbonImmutable $now): array {
        abort_unless(in_array($time,$this->timesFor($meeting),true),422,'Invalid attendance checkpoint.');
        abort_unless($this->eligible($user,$now)->contains('id',$meeting->id),403,'This Prime Meeting is not eligible for attendance tracking.');
        abort_if($now->lt($now->setTimeFromTimeString($time)),409,'This attendance checkpoint is not available yet.');
        return DB::transaction(function()use($user,$meeting,$time,$now){
            $checkpoint = SessionAttendanceCheckpoint::firstOrCreate(['user_id'=>$user->id,'prime_meeting_id'=>$meeting->id,'occurrence_date'=>$now->toDateString(),'checkpoint_time'=>$time.':00'],['percentage'=>100,'clicked_at'=>$now]);
            if ((int) $checkpoint->percentage < 100) {
                $checkpoint->update(['percentage'=>100,'clicked_at'=>$now]);
            }
            return $this->state($user,$meeting,$now);
        });
    }
}

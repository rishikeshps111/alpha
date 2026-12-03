<?php
namespace App\Services;
use App\Models\AnnouncementNotice;
use App\Models\DailyLevelAttempt;
use App\Models\IndependentAlarm;
use App\Models\MobileNotification;
use App\Models\User;
use Carbon\CarbonImmutable;
class MobileNotificationService
{
    public function __construct(private NotificationDeliveryWindow $deliveryWindow) {}
    public function sync(User $user): void
    {
        if (!$this->deliveryWindow->bounds()) return;
        $now = CarbonImmutable::now('Asia/Kolkata');
        foreach (IndependentAlarm::forUser($user)->get() as $alarm) {
            $at = CarbonImmutable::parse($now->toDateString().' '.$alarm->alarm_time, 'Asia/Kolkata');
            if ($at->lte($now)) {
                $legacyKey = 'alarm:'.$alarm->id.':'.$now->toDateString();
                // Preserve an already recorded occurrence when upgrading the key format.
                $legacy = MobileNotification::where('user_id', $user->id)->where('event_key', $legacyKey)->first();
                if ($legacy && $legacy->event_at->equalTo($at)) continue;
                $key = $legacyKey.':'.$at->format('Hi');
                $this->record($user, $key, 'independent_alarm', $alarm->title, $alarm->title, $at, app(AlarmNotificationPolicy::class)->data($alarm->id, $key, $at));
            }
        }
        $checkpointService=app(\App\Services\SessionCheckpointService::class);
        foreach ($checkpointService->eligible($user,$now) as $meeting) foreach ($checkpointService->timesFor($meeting) as $time) {
            $at=$now->setTimeFromTimeString($time);
            if ($now->lt($at)) continue;
            $data = ['screen'=>'attendance_checkpoint','prime_meeting_id'=>(string)$meeting->id,'checkpoint_time'=>$time,'percentage'=>'100'];
            $message = 'Confirm your attendance for Prime Meeting.';
            $event = $this->record($user,$checkpointService->notificationKey($meeting, $now),'attendance_checkpoint','Prime Meeting Attendance',$message,$at,$data);
            if ($event && (string) ($event->data['percentage'] ?? '') !== '100') {
                $event->update(['message' => $message, 'data' => $data]);
            }
        }
        foreach (AnnouncementNotice::where('is_active', true)->get() as $notice) {
            $weekdays = array_map('intval', $notice->delivery_weekdays ?? []);
            if ($weekdays) {
                // Recurring notices are recorded only on their selected IST weekday,
                // once their configured time has arrived. The date in the key makes
                // every scheduled occurrence independently deliverable.
                $scheduledAt = $now->setTimeFromTimeString((string) ($notice->delivery_time ?? '00:00:00'));
                if (!in_array($now->dayOfWeek, $weekdays, true) || $now->lt($scheduledAt)) continue;
                $eventKey = 'announcement:'.$notice->id.':'.$notice->revision.':'.$now->toDateString();
            } else {
                $displayAt = $notice->display_datetime
                    ? CarbonImmutable::parse($notice->display_datetime, 'Asia/Kolkata') : null;
                if ($displayAt) {
                    // A chosen date/time is a one-time IST delivery schedule.
                    // Do not replay it tomorrow if the scheduler was down.
                    if (!$displayAt->isSameDay($now) || $now->lt($displayAt)) continue;
                    $scheduledAt = $displayAt;
                } else {
                    if (!$this->deliveryWindow->announcementIsNew($notice)) continue;
                    $scheduledAt = null;
                }
                $eventKey = 'announcement:'.$notice->id.':'.$notice->revision;
            }
            $displayAt = $notice->display_datetime
                ? CarbonImmutable::parse($notice->display_datetime, 'Asia/Kolkata') : null;
            $shownAt = $scheduledAt ?? $displayAt;
            $message = $notice->short_description.($shownAt ? "\n".$shownAt->format('d M Y h:i A').' IST' : '');
            $this->record($user, $eventKey, 'announcement', $notice->title, $message,
                $scheduledAt ?? CarbonImmutable::parse($notice->updated_at), ['announcement_id' => $notice->id, 'display_datetime' => $shownAt?->toIso8601String(), 'delivery_weekdays' => $weekdays]);
        }
        $reminder = app(DailyLevelService::class)->opensAt($now);
        if ($now->gte($reminder)) {
            $this->record($user, 'quiz-reminder:'.$now->toDateString(), 'quiz_reminder', 'Submit Your Crown Attendance', 'Your Crown Attendance is available.', $reminder, ['screen' => 'daily_quiz']);
        }
        $weeklyReportAt = $now->startOfWeek(CarbonImmutable::WEDNESDAY)->setTime(7, 0);
        if ($now->dayOfWeek === CarbonImmutable::WEDNESDAY && $now->gte($weeklyReportAt)) {
            $this->record($user, 'quiz-report:'.$weeklyReportAt->toDateString(), 'quiz_report', 'Weekly Quiz Report', 'Your weekly and overall quiz report is available.', $weeklyReportAt, ['week_ending' => $weeklyReportAt->toDateString(), 'screen' => 'quiz_report']);
        }
    }
    public function record(User $user, string $key, string $type, string $title, string $message, $at, array $data = []): ?MobileNotification
    {
        if (!$this->deliveryWindow->allows($at)) return null;
        return MobileNotification::firstOrCreate(['user_id' => $user->id, 'event_key' => $key],
            ['type' => $type, 'title' => $title, 'message' => $message, 'data' => $data, 'event_at' => $at]);
    }
    public function forSessionFeed(User $user): \Illuminate\Support\Collection
    {
        $this->sync($user);
        return $this->visible($user)->orderByDesc('event_at')->orderByDesc('id')->get()->map(function ($item) {
            $eventAt = $item->event_at->copy()->timezone('Asia/Kolkata');
            $data = $item->data ?? [];
            if ($item->type === 'independent_alarm') $data = array_merge($data, app(AlarmNotificationPolicy::class)->data((int) $data['alarm_id'], $item->event_key, $eventAt));
            return [
                // Prefix new IDs to avoid collisions with existing notification IDs.
                'id' => 'mobile:'.$item->id, 'notification_key' => 'mobile:'.$item->id,
                'source' => 'mobile', 'type' => $item->type, 'title' => $item->title,
                'message' => $item->type === 'announcement' && empty($data['display_datetime'])
                    ? $item->message."\n".$eventAt->format('d M Y h:i A').' IST'
                    : $item->message,
                'data' => $data,
                'event_at' => $eventAt->toIso8601String(),
                'event_time' => $eventAt->format('d M Y h:i A'),
                'time' => $eventAt->format('d M Y h:i A'),
            ];
        });
    }
    public function visible(User $user)
    {
        $alarmIds = IndependentAlarm::forUser($user)->pluck('id')->all();
        $noticeIds = AnnouncementNotice::where('is_active', true)->pluck('id')->all();
        $now = CarbonImmutable::now('Asia/Kolkata');
        $checkpoints = app(SessionCheckpointService::class);
        $checkpointKeys = $checkpoints->eligible($user, $now)->map(fn ($meeting) => $checkpoints->notificationKey($meeting, $now));
        return $this->deliveryWindow->constrain(MobileNotification::where('user_id', $user->id), 'event_at', 'mobile_after_id')->where(function ($query) use ($alarmIds, $noticeIds, $checkpointKeys) {
            $query->whereNotIn('type', ['independent_alarm', 'announcement', 'attendance_checkpoint'])
                ->orWhere(function ($q) use ($alarmIds) { $q->where('type', 'independent_alarm')->whereIn('data->alarm_id', $alarmIds); })
                ->orWhere(function ($q) use ($noticeIds) { $q->where('type', 'announcement')->whereIn('data->announcement_id', $noticeIds); })
                ->orWhere(function ($q) use ($checkpointKeys) { $q->where('type', 'attendance_checkpoint')->whereIn('event_key', $checkpointKeys); });
        });
    }
}

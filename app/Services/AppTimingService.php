<?php

namespace App\Services;

use App\Models\GeneralSetting;
use App\Models\IndependentAlarmSetting;
use App\Models\PrimeMeeting;
use App\Models\SessionSchedule;
use App\Models\SessionSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class AppTimingService
{
    public const TIMEZONE = 'Asia/Kolkata';

    public function alarm(?User $user = null): array
    {
        if (Schema::hasTable('independent_alarms')) return $this->alarms($user)[0] ?? ['enabled' => false, 'title' => 'Daily Alarm', 'alarm_time' => null, 'alarm_at' => null, 'repeat' => 'daily', 'timezone' => self::TIMEZONE];
        $setting = Schema::hasTable('independent_alarm_settings') ? IndependentAlarmSetting::first() : null;
        $now = Carbon::now(self::TIMEZONE);
        $alarmAt = $setting?->alarm_time ? Carbon::parse($now->toDateString().' '.$setting->alarm_time, self::TIMEZONE) : null;
        if ($alarmAt && $alarmAt->lt($now)) {
            $alarmAt->addDay();
        }

        return ['enabled' => (bool) ($setting?->enabled && $alarmAt), 'title' => $setting?->title ?? 'Daily Alarm',
            'alarm_time' => $setting?->alarm_time ? substr($setting->alarm_time, 0, 5) : null,
            'alarm_at' => $setting?->enabled ? $alarmAt?->toIso8601String() : null,
            'repeat' => 'daily', 'timezone' => self::TIMEZONE];
    }

    public function alarms(?User $user): array
    {
        if (!$user || !Schema::hasTable('independent_alarms')) return [];
        $now = Carbon::now(self::TIMEZONE);
        return \App\Models\IndependentAlarm::forUser($user)->orderBy('alarm_time')->get()->map(function ($setting) use ($now) {
            $at = Carbon::parse($now->toDateString().' '.$setting->alarm_time, self::TIMEZONE);
            if ($at->lt($now)) $at->addDay();
            return ['id' => $setting->id, 'enabled' => true, 'title' => $setting->title,
                'alarm_time' => substr($setting->alarm_time, 0, 5), 'alarm_at' => $at->toIso8601String(),
                'repeat' => 'daily', 'timezone' => self::TIMEZONE];
        })->all();
    }

    public function prime(?PrimeMeeting $meeting = null, ?bool $visible = null): ?array
    {
        if (! $meeting && Schema::hasTable('prime_meetings')) {
            $meeting = PrimeMeeting::where('is_general', true)->where('status', true)->first();
        }
        if ($visible === null) {
            $visible = Schema::hasTable('general_settings') ? (GeneralSetting::first()?->prime_meeting_visible ?? true) : true;
        }
        if (! $meeting || ! $meeting->status || ! $visible || ! $meeting->meeting_time) {
            return null;
        }
        $now = Carbon::now(self::TIMEZONE);
        $start = Carbon::parse($now->toDateString().' '.$meeting->meeting_time, self::TIMEZONE);
        $before = $meeting->animation_start_time ? Carbon::parse($now->toDateString().' '.$meeting->animation_start_time, self::TIMEZONE) : null;
        if ($before && $before->gt($start)) {
            $before->subDay();
        }
        if ($now->gte($start)) {
            $start->addDay();
            $before?->addDay();
        }

        return ['zoom_link' => $meeting->zoom_link, 'meeting_time' => $meeting->meeting_time,
            'session_time' => $start->format('h:i A'), 'before_time' => $before?->format('h:i A'),
            'animation_start_time' => $meeting->animation_start_time ? substr($meeting->animation_start_time, 0, 5) : null,
            'meeting_at' => $start->toIso8601String(), 'animation_starts_at' => $before?->toIso8601String(),
            'animation_enabled' => $before !== null, 'is_animating' => $before !== null && $now->gte($before) && $now->lt($start),
            'attendance_checkpoint_times' => app(SessionCheckpointService::class)->timesFor($meeting),
            'timezone' => self::TIMEZONE];
    }

    public function training(User $user, Collection $sessions, ?SessionSetting $setting): array
    {
        $now = Carbon::now(self::TIMEZONE);

        return $sessions->filter(function ($session) use ($user, $now) {
            if ($session->session_type !== 'training' || ($session->status !== null && ! (bool) $session->status)) {
                return false;
            }
            if (! in_array($now->format('l'), $session->day ?? [], true)) {
                return false;
            }
            $audience = $session->selected_user_ids;

            return $audience === null || (int) $session->created_by === (int) $user->id || in_array((int) $user->id, array_map('intval', $audience), true);
        })->map(function ($session) use ($now, $setting) {
            $start = Carbon::parse($now->toDateString().' '.$session->from_time, self::TIMEZONE);
            $end = Carbon::parse($now->toDateString().' '.$session->to_time, self::TIMEZONE);
            if ($end->lt($start)) {
                $end->addDay();
            }
            $before = $start->copy()->subMinutes((int) ($setting?->reminder_before ?? 0));

            return ['session_id' => $session->id, 'session_name' => $session->session_name,
                'session_time' => $start->format('h:i A'), 'before_time' => $before->format('h:i A'),
                'starts_at' => $start->toIso8601String(), 'before_at' => $before->toIso8601String(), 'ends_at' => $end->toIso8601String()];
        })->sortBy('starts_at')->values()->all();
    }

    public function forUser(User $user): array
    {
        $sessions = Schema::hasTable('sessions_schedule') ? SessionSchedule::all() : collect();
        $setting = Schema::hasTable('session_settings') ? SessionSetting::first() : null;

        return $this->payload($user, $sessions, $setting);
    }

    public function payload(User $user, Collection $sessions, ?SessionSetting $setting): array
    {
        $now = Carbon::now(self::TIMEZONE);
        $training = $this->training($user, $sessions, $setting);
        $visible = Schema::hasTable('general_settings') ? (GeneralSetting::first()?->zoom_meeting_link ?? true) : true;
        if (! $visible) {
            $training = [];
        }
        $next = collect($training)->first(fn ($session) => Carbon::parse($session['ends_at'])->gte($now));

        return ['server_time' => $now->toDateTimeString(), 'timezone' => self::TIMEZONE,
            'session_time' => $next['session_time'] ?? null, 'before_time' => $next['before_time'] ?? null,
            'sessions' => $training, 'prime_meeting' => $this->prime(), 'independent_alarm' => $this->alarm($user), 'independent_alarms' => $this->alarms($user)];
    }
}

<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\SessionSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AttendanceStatusCalculator
{
    public static function forAttendance(Attendance $attendance): array
    {
        $logs = $attendance->relationLoaded('attendanceLogs')
            ? $attendance->attendanceLogs
            : $attendance->attendanceLogs()->get();

        if ($logs->isNotEmpty()) {
            return self::fromLogs($logs, $attendance->sessions);
        }

        return [
            'attended_minutes' => self::attendedMinutesFromTimes($attendance->start_time, $attendance->end_time),
            'status' => self::statusFromTimes($attendance->sessions, $attendance->start_time, $attendance->end_time),
        ];
    }

    public static function fromLogs(Collection $logs, ?SessionSchedule $session): array
    {
        $logs = $logs->sortBy('occurred_at')->values();
        $activeJoin = null;
        $attendedSeconds = 0;
        $hasJoin = false;

        foreach ($logs as $log) {
            if ($log->event_type === 'join') {
                $hasJoin = true;
                $activeJoin = $log->occurred_at?->copy();
                continue;
            }

            if ($log->event_type === 'leave' && $activeJoin && $log->occurred_at) {
                $attendedSeconds += max(0, $activeJoin->diffInSeconds($log->occurred_at, false));
                $activeJoin = null;
            }
        }

        $attendedMinutes = self::secondsToAttendanceMinutes($attendedSeconds);

        return [
            'attended_minutes' => $attendedMinutes,
            'status' => self::resolveStatus($session, $attendedMinutes, $hasJoin),
        ];
    }

    public static function statusFromTimes(?SessionSchedule $session, ?string $start, ?string $end): string
    {
        $attendedMinutes = self::attendedMinutesFromTimes($start, $end);
        $hasAttendance = !empty($start) || !empty($end);

        return self::resolveStatus($session, $attendedMinutes, $hasAttendance);
    }

    public static function attendedMinutesFromTimes(?string $start, ?string $end): int
    {
        if (!$start || !$end) {
            return 0;
        }

        $seconds = strtotime($end) - strtotime($start);

        return self::secondsToAttendanceMinutes($seconds);
    }

    public static function sessionDurationMinutes(string $fromTime, string $toTime): int
    {
        $seconds = strtotime($toTime) - strtotime($fromTime);

        return $seconds > 0 ? (int) floor($seconds / 60) : 0;
    }

    public static function minimumAttendanceMinutes(?SessionSchedule $session): int
    {
        if (!$session) {
            return 60;
        }

        $configured = (int) ($session->min_attendance_minutes ?? 0);

        if ($configured === 0) {
            return 0;
        }

        if ($configured > 0) {
            return $configured;
        }

        return max(1, self::sessionDurationMinutes((string) $session->from_time, (string) $session->to_time));
    }

    public static function resolveStatus(?SessionSchedule $session, int $attendedMinutes, bool $hasAttendance): string
    {
        if (!$hasAttendance || $attendedMinutes <= 0) {
            return 'Absent';
        }

        $minimumAttendanceMinutes = self::minimumAttendanceMinutes($session);

        if ($minimumAttendanceMinutes === 0) {
            return 'Full';
        }

        return $attendedMinutes >= $minimumAttendanceMinutes ? 'Full' : 'Half';
    }

    private static function secondsToAttendanceMinutes(int $seconds): int
    {
        if ($seconds <= 0) {
            return 0;
        }

        return (int) ceil($seconds / 60);
    }
}
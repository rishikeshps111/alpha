<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\SessionAttendanceLog;
use App\Models\SessionSchedule;
use App\Models\SessionAttendanceSync;
use App\Models\SessionZoomRegistrant;
use App\Models\User;
use App\Support\AttendanceStatusCalculator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Support\Arr;
use RuntimeException;

class ZoomAttendanceReportService
{
    public function pendingSyncs(int $lookbackDays = 2): Collection
    {
        $timezone = config('services.zoom.timezone', 'Asia/Kolkata');
        $today = Carbon::now($timezone)->startOfDay();
        $fromDate = $today->copy()->subDays(max(0, $lookbackDays));

        /** @var Collection<int, SessionSchedule> $sessions */
        $sessions = SessionSchedule::query()
            ->whereNotNull('zoom_meeting_id')
            ->get()
            ->values();

        $pending = collect();

        foreach ($sessions as $session) {
            $cursor = $fromDate->copy();

            while ($cursor->lessThanOrEqualTo($today)) {
                if (
                    app(ZoomSessionService::class)->occursOnDate($session, $cursor)
                    && $this->sessionHasEnded($session, $cursor)
                    && !$this->hasQueuedOrSynced($session, $cursor)
                ) {
                    $pending->push([
                        'session_id' => $session->id,
                        'occurrence_date' => $cursor->toDateString(),
                    ]);
                }

                $cursor->addDay();
            }
        }

        return $pending;
    }

    public function syncSessionForDate(SessionSchedule $session, Carbon $targetDate): int
    {
        if (!$session->zoom_meeting_id) {
            return 0;
        }

        $targetDate = $targetDate->copy()->timezone(config('services.zoom.timezone', 'Asia/Kolkata'))->startOfDay();
        $sync = SessionAttendanceSync::query()->firstOrCreate(
            [
                'session_id' => $session->id,
                'occurrence_date' => $targetDate->toDateString(),
            ],
            [
                'status' => 'pending',
            ]
        );

        if ($sync->status === 'synced') {
            return 0;
        }

        $sync->forceFill([
            'status' => 'processing',
            'last_error' => null,
        ])->save();

        try {
            $participants = $this->fetchParticipants($session);
            $createdCount = $this->applyParticipantsForDate($session, $targetDate, $participants);

            $sync->forceFill([
                'status' => 'synced',
                'imported_events' => $createdCount,
                'synced_at' => now(),
                'last_error' => null,
            ])->save();

            return $createdCount;
        } catch (RuntimeException $exception) {
            $sync->forceFill([
                'status' => 'failed',
                'last_error' => $exception->getMessage(),
            ])->save();

            throw $exception;
        }
    }

    public function resyncSessionForDate(SessionSchedule $session, Carbon $targetDate): int
    {
        if (!$session->zoom_meeting_id) {
            throw new RuntimeException('Zoom meeting is not configured for this session.');
        }

        $targetDate = $targetDate->copy()->timezone(config('services.zoom.timezone', 'Asia/Kolkata'))->startOfDay();
        $sync = SessionAttendanceSync::query()->firstOrCreate(
            [
                'session_id' => $session->id,
                'occurrence_date' => $targetDate->toDateString(),
            ],
            [
                'status' => 'pending',
            ]
        );

        $sync->forceFill([
            'status' => 'processing',
            'imported_events' => 0,
            'synced_at' => null,
            'last_error' => null,
        ])->save();

        try {
            $participants = $this->fetchParticipants($session);

            $createdCount = DB::transaction(function () use ($session, $targetDate, $participants) {
                $this->clearAttendanceForDate($session, $targetDate);

                return $this->applyParticipantsForDate($session, $targetDate, $participants);
            });

            $sync->forceFill([
                'status' => 'synced',
                'imported_events' => $createdCount,
                'synced_at' => now(),
                'last_error' => null,
            ])->save();

            return $createdCount;
        } catch (RuntimeException $exception) {
            $sync->forceFill([
                'status' => 'failed',
                'last_error' => $exception->getMessage(),
            ])->save();

            throw $exception;
        }
    }

    public function syncSession(SessionSchedule $session): int
    {
        return $this->syncSessionForDate($session, Carbon::now(config('services.zoom.timezone', 'Asia/Kolkata')));
    }

    private function syncParticipantEvents(SessionSchedule $session, array $participant, Carbon $targetDate): int
    {
        $registrantId = $this->participantValue($participant, ['registrant_id', 'registrantId', 'id']);
        $email = $this->participantValue($participant, ['user_email', 'email', 'name']);

        $registrant = null;
        if ($registrantId !== null) {
            $registrant = SessionZoomRegistrant::query()
                ->where('session_id', $session->id)
                ->where('zoom_registrant_id', $registrantId)
                ->first();
        }

        $user = $registrant?->user;
        if (!$user && $email !== null) {
            $user = User::query()->where('email', $email)->first();
        }

        if (!$user) {
            return 0;
        }

        $created = 0;
        $joinTime = $this->participantValue($participant, ['join_time']);
        $leaveTime = $this->participantValue($participant, ['leave_time']);
        $localTargetDate = $targetDate->toDateString();

        if ($joinTime && $this->isForDate(Carbon::parse($joinTime), $localTargetDate)) {
            $created += $this->storeEvent($session, $user, $participant, 'join', Carbon::parse($joinTime), $registrant?->join_url, $registrantId);
        }

        if ($leaveTime && $this->isForDate(Carbon::parse($leaveTime), $localTargetDate)) {
            $created += $this->storeEvent($session, $user, $participant, 'leave', Carbon::parse($leaveTime), null, $registrantId);
        }

        if (($joinTime && $this->isForDate(Carbon::parse($joinTime), $localTargetDate)) || ($leaveTime && $this->isForDate(Carbon::parse($leaveTime), $localTargetDate))) {
            $this->syncAttendanceFromLogs($session, $user, Carbon::parse($joinTime ?: $leaveTime));
        }

        return $created;
    }

    public function hasQueuedOrSynced(SessionSchedule $session, Carbon $targetDate): bool
    {
        return SessionAttendanceSync::query()
            ->where('session_id', $session->id)
            ->whereDate('occurrence_date', $targetDate->toDateString())
            ->whereIn('status', ['pending', 'processing', 'synced'])
            ->exists();
    }

    private function fetchParticipants(SessionSchedule $session): array
    {
        $participants = [];
        $nextPageToken = null;

        do {
            $response = app(ZoomSessionService::class)->reportParticipants($session->zoom_meeting_id, $nextPageToken);
            $participants = array_merge($participants, Arr::get($response, 'participants', []));
            $nextPageToken = Arr::get($response, 'next_page_token') ?: null;
        } while ($nextPageToken !== null && $nextPageToken !== '');

        return $participants;
    }

    private function applyParticipantsForDate(SessionSchedule $session, Carbon $targetDate, array $participants): int
    {
        $createdCount = 0;

        foreach ($participants as $participant) {
            $createdCount += $this->syncParticipantEvents($session, $participant, $targetDate);
        }

        $this->syncAbsentRegistrants($session, $targetDate);

        return $createdCount;
    }

    private function clearAttendanceForDate(SessionSchedule $session, Carbon $targetDate): void
    {
        $localDate = $targetDate->copy()->timezone(config('services.zoom.timezone', 'Asia/Kolkata'))->toDateString();

        Attendance::query()
            ->where('session', (string) $session->id)
            ->whereDate('date', $localDate)
            ->delete();

        SessionAttendanceLog::query()
            ->where('session_id', $session->id)
            ->whereDate('occurred_at', $localDate)
            ->delete();
    }

    private function isForDate(Carbon $occurredAt, string $targetDate): bool
    {
        return $occurredAt
            ->copy()
            ->timezone(config('services.zoom.timezone', 'Asia/Kolkata'))
            ->toDateString() === $targetDate;
    }

    private function syncAttendanceFromLogs(SessionSchedule $session, User $user, Carbon $occurredAt): void
    {
        $localDate = $occurredAt->copy()->timezone(config('services.zoom.timezone', 'Asia/Kolkata'))->toDateString();

        $logs = SessionAttendanceLog::query()
            ->where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->whereDate('occurred_at', $localDate)
            ->orderBy('occurred_at')
            ->get();

        if ($logs->isEmpty()) {
            return;
        }

        $firstJoin = $logs->firstWhere('event_type', 'join');
        $lastLeave = $logs->reverse()->firstWhere('event_type', 'leave');
        $metrics = AttendanceStatusCalculator::fromLogs($logs, $session);

        $attendance = Attendance::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'session' => (string) $session->id,
                'date' => $localDate,
            ],
            [
                'role' => (string) $user->role,
                'start_time' => $firstJoin?->occurred_at?->copy()->timezone(config('services.zoom.timezone', 'Asia/Kolkata'))->format('H:i:s'),
                'end_time' => $lastLeave?->occurred_at?->copy()->timezone(config('services.zoom.timezone', 'Asia/Kolkata'))->format('H:i:s'),
                'status' => $metrics['status'],
                'remarks' => 'Synced from Zoom participant report',
                'created_by' => $user->id,
            ]
        );

        SessionAttendanceLog::query()
            ->where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->whereNull('attendance_id')
            ->whereDate('occurred_at', $localDate)
            ->update(['attendance_id' => $attendance->id]);
    }

    private function syncAbsentRegistrants(SessionSchedule $session, Carbon $targetDate): void
    {
        $localDate = $targetDate->copy()->timezone(config('services.zoom.timezone', 'Asia/Kolkata'))->toDateString();

        $registrants = SessionZoomRegistrant::query()
            ->with('user')
            ->where('session_id', $session->id)
            ->get();

        foreach ($registrants as $registrant) {
            if (!$registrant->user) {
                continue;
            }

            $hasLogs = SessionAttendanceLog::query()
                ->where('session_id', $session->id)
                ->where('user_id', $registrant->user_id)
                ->whereDate('occurred_at', $localDate)
                ->exists();

            if ($hasLogs) {
                continue;
            }

            Attendance::query()->updateOrCreate(
                [
                    'user_id' => $registrant->user_id,
                    'session' => (string) $session->id,
                    'date' => $localDate,
                ],
                [
                    'role' => (string) $registrant->user->role,
                    'start_time' => null,
                    'end_time' => null,
                    'status' => 'Absent',
                    'remarks' => 'User did not join the meeting.',
                    'created_by' => $registrant->user_id,
                ]
            );
        }
    }

    private function sessionHasEnded(SessionSchedule $session, Carbon $targetDate): bool
    {
        $timezone = config('services.zoom.timezone', 'Asia/Kolkata');
        $endAt = Carbon::parse($targetDate->toDateString() . ' ' . $session->to_time, $timezone);

        return $endAt->lessThanOrEqualTo(Carbon::now($timezone));
    }

    private function storeEvent(SessionSchedule $session, User $user, array $participant, string $eventType, Carbon $occurredAt, ?string $joinUrl, ?string $registrantId): int
    {
        $occurredAt = $occurredAt->copy()->timezone(config('services.zoom.timezone', 'Asia/Kolkata'));

        $eventHash = hash('sha256', json_encode([
            'source' => 'zoom_report',
            'session_id' => $session->id,
            'user_id' => $user->id,
            'event_type' => $eventType,
            'occurred_at' => $occurredAt->toIso8601String(),
            'registrant_id' => $registrantId,
            'participant' => $participant,
        ]));

        $log = SessionAttendanceLog::query()->firstOrCreate(
            ['event_hash' => $eventHash],
            [
                'session_id' => $session->id,
                'user_id' => $user->id,
                'event_type' => $eventType,
                'source' => 'zoom_report',
                'zoom_registrant_id' => $registrantId,
                'occurred_at' => $occurredAt,
                'join_url' => $joinUrl,
                'raw_payload' => $participant,
            ]
        );

        return $log->wasRecentlyCreated ? 1 : 0;
    }

    private function participantValue(array $participant, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = Arr::get($participant, $key);
            if ($value !== null && $value !== '') {
                return (string) $value;
            }
        }

        return null;
    }
}
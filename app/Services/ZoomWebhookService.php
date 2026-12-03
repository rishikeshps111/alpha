<?php

namespace App\Services;

use App\Jobs\SyncSessionAttendanceReport;
use App\Models\Attendance;
use App\Models\Notification;
use App\Models\SessionAttendanceLog;
use App\Models\SessionAttendanceSync;
use App\Models\SessionSchedule;
use App\Models\SessionZoomRegistrant;
use App\Models\User;
use App\Support\AttendanceStatusCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use RuntimeException;

class ZoomWebhookService
{
    public function assertValidSignature(Request $request): void
    {
        $secret = $this->secretToken();
        $timestamp = (string) $request->header('x-zm-request-timestamp', '');
        $signature = (string) $request->header('x-zm-signature', '');

        if ($secret === '') {
            throw new RuntimeException('Zoom webhook secret token is missing.');
        }

        if ($timestamp === '' || $signature === '') {
            throw new RuntimeException('Missing Zoom webhook signature headers.');
        }

        $message = 'v0:' . $timestamp . ':' . $request->getContent();
        $expected = 'v0=' . hash_hmac('sha256', $message, $secret);

        if (!hash_equals($expected, $signature)) {
            throw new RuntimeException('Invalid Zoom webhook signature.');
        }
    }

    public function buildEndpointValidationResponse(string $plainToken): array
    {
        return [
            'plainToken' => $plainToken,
            'encryptedToken' => hash_hmac('sha256', $plainToken, $this->secretToken()),
        ];
    }

    public function handle(array $payload): array
    {
        $event = (string) Arr::get($payload, 'event', '');

        if (!in_array($event, ['meeting.participant_joined', 'meeting.participant_left', 'meeting.ended'], true)) {
            return [
                'status' => true,
                'message' => 'Event ignored',
            ];
        }

        $meetingId = (string) Arr::get($payload, 'payload.object.id', '');
        $participant = Arr::get($payload, 'payload.object.participant', []);

        $session = SessionSchedule::query()->where('zoom_meeting_id', $meetingId)->first();

        if (!$session) {
            return [
                'status' => true,
                'message' => 'No matching session for meeting',
            ];
        }

        if ($event === 'meeting.ended') {
            $occurredAt = $this->resolveMeetingEndedAt($payload);
            $this->queueAttendanceReportSync($session, $occurredAt);

            return [
                'status' => true,
                'message' => 'Meeting end queued for attendance import',
            ];
        }

        $registrantId = $this->participantValue($participant, ['registrant_id', 'registrantId']);
        $email = $this->participantValue($participant, ['user_email', 'email']);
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
            return [
                'status' => true,
                'message' => 'No matching app user for participant',
            ];
        }

        $eventType = $event === 'meeting.participant_joined' ? 'join' : 'leave';
        $occurredAt = $this->resolveOccurredAt($payload, $participant, $eventType);
        $eventHash = hash('sha256', json_encode([
            'event' => $event,
            'meeting_id' => $meetingId,
            'user_id' => $user->id,
            'registrant_id' => $registrantId,
            'occurred_at' => $occurredAt->toIso8601String(),
            'participant' => $participant,
        ]));

        $log = SessionAttendanceLog::query()->firstOrCreate(
            ['event_hash' => $eventHash],
            [
                'session_id' => $session->id,
                'user_id' => $user->id,
                'event_type' => $eventType,
                'source' => 'zoom_webhook',
                'zoom_registrant_id' => $registrantId,
                'occurred_at' => $occurredAt,
                'join_url' => $eventType === 'join' ? ($registrant?->join_url) : null,
                'raw_payload' => $payload,
            ]
        );

        $this->syncAttendanceFromLogs($session, $user, $occurredAt);

        if ($eventType === 'leave') {
            $this->queueAttendanceReportSync($session, $occurredAt);
        }

        return [
            'status' => true,
            'message' => 'Webhook processed',
            'log_id' => $log->id,
        ];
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

        $firstJoin = $logs->firstWhere('event_type', 'join');
        $lastLeave = $logs->reverse()->firstWhere('event_type', 'leave');
        $latestLog = $logs->last();
        $metrics = AttendanceStatusCalculator::fromLogs($logs, $session);
        $status = $latestLog?->event_type === 'join' ? 'Joined' : $metrics['status'];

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
                'status' => $status,
                'remarks' => 'Tracked automatically via Zoom webhook',
                'created_by' => $user->id,
            ]
        );

        SessionAttendanceLog::query()
            ->where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->whereNull('attendance_id')
            ->whereDate('occurred_at', $localDate)
            ->update(['attendance_id' => $attendance->id]);

        if ($status === 'Full') {
            $this->maybeCreateMilestoneNotification($user);
        }
    }

    private function maybeCreateMilestoneNotification(User $user): void
    {
        $attendanceCount = Attendance::query()
            ->where('user_id', $user->id)
            ->where('status', 'Full')
            ->count();

        $alreadyNotified = Notification::query()
            ->where('user_id', $user->id)
            ->where('title', 'Milestone Achieved')
            ->exists();

        if ($attendanceCount < 50 || $alreadyNotified) {
            return;
        }

        Notification::query()->create([
            'user_id' => $user->id,
            'title' => 'Milestone Achieved',
            'message' => 'You reached 50 attendance 🎉',
        ]);

        $director = User::query()->find($user->director_id);

        if ($director) {
            Notification::query()->create([
                'user_id' => $director->id,
                'title' => 'Team Achievement 🎯',
                'message' => $user->name . ' has completed 50 sessions.',
            ]);
        }
    }

    private function resolveOccurredAt(array $payload, array $participant, string $eventType): Carbon
    {
        $candidate = $eventType === 'join'
            ? $this->participantValue($participant, ['join_time'])
            : $this->participantValue($participant, ['leave_time']);

        if (!$candidate) {
            $eventTs = Arr::get($payload, 'event_ts');
            if ($eventTs) {
                return Carbon::createFromTimestampMs((int) $eventTs, config('app.timezone', 'UTC'));
            }
        }

        return $candidate 
            ? Carbon::parse($candidate)->timezone(config('app.timezone', 'UTC')) 
            : Carbon::now(config('app.timezone', 'UTC'));
    }

    private function resolveMeetingEndedAt(array $payload): Carbon
    {
        $candidate = Arr::get($payload, 'payload.object.end_time')
            ?: Arr::get($payload, 'payload.object.start_time');

        if (is_string($candidate) && trim($candidate) !== '') {
            return Carbon::parse($candidate)->timezone(config('app.timezone', 'UTC'));
        }

        $eventTs = Arr::get($payload, 'event_ts');

        if ($eventTs) {
            return Carbon::createFromTimestampMs((int) $eventTs, config('app.timezone', 'UTC'));
        }

        return Carbon::now(config('app.timezone', 'UTC'));
    }

    private function queueAttendanceReportSync(SessionSchedule $session, Carbon $occurredAt): void
    {
        if (!$session->zoom_meeting_id) {
            return;
        }

        $timezone = config('services.zoom.timezone', 'Asia/Kolkata');
        $targetDate = $occurredAt->copy()->timezone($timezone)->startOfDay();
        $sync = SessionAttendanceSync::query()->firstOrNew([
            'session_id' => $session->id,
            'occurrence_date' => $targetDate->toDateString(),
        ]);

        if (in_array($sync->status, ['pending', 'processing', 'synced'], true)) {
            return;
        }

        $sync->fill([
            'status' => 'pending',
            'imported_events' => $sync->imported_events ?? 0,
            'last_error' => null,
            'synced_at' => null,
        ])->save();

        SyncSessionAttendanceReport::dispatch($session->id, $targetDate->toDateString())
            ->delay(now()->addMinutes(10));
    }

    private function participantValue(array $participant, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = Arr::get($participant, $key);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    private function secretToken(): string
    {
        return (string) config('services.zoom.webhook_secret_token', '');
    }
}
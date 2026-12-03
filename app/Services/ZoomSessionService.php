<?php

namespace App\Services;

use App\Models\SessionSchedule;
use App\Models\SessionZoomRegistrant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ZoomSessionService
{
    private const DAY_TO_ZOOM = [
        'Sunday' => 1,
        'Monday' => 2,
        'Tuesday' => 3,
        'Wednesday' => 4,
        'Thursday' => 5,
        'Friday' => 6,
        'Saturday' => 7,
    ];

    public function syncMeeting(SessionSchedule $session): SessionSchedule
    {
        $payload = $this->buildMeetingPayload($session);

        if ($session->zoom_meeting_id) {
            $this->request('patch', '/meetings/' . $session->zoom_meeting_id, $payload);

            $meeting = $this->request('get', '/meetings/' . $session->zoom_meeting_id);
        } else {
            $meeting = $this->request('post', '/users/' . $this->hostUserId() . '/meetings', $payload);
        }

        $session->forceFill([
            'zoom_meeting_id' => (string) Arr::get($meeting, 'id'),
            'zoom_start_url' => Arr::get($meeting, 'start_url'),
            'zoom_join_url' => Arr::get($meeting, 'join_url'),
            'zoom_link' => Arr::get($meeting, 'join_url'),
        ])->save();

        SessionZoomRegistrant::query()->where('session_id', $session->id)->delete();

        return $session->fresh();
    }

    public function deleteMeeting(SessionSchedule $session): void
    {
        if ($session->zoom_meeting_id) {
            $this->request('delete', '/meetings/' . $session->zoom_meeting_id);
        }

        SessionZoomRegistrant::query()->where('session_id', $session->id)->delete();
    }

    public function getJoinLinkForUser(SessionSchedule $session, User $user): string
    {
        if (empty($user->email)) {
            throw new RuntimeException('User email is required to generate a Zoom link.');
        }

        if (empty($session->zoom_meeting_id)) {
            throw new RuntimeException('Zoom meeting is not configured for this session.');
        }

        $registrant = SessionZoomRegistrant::query()->where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->first();

        if ($registrant) {
            return $registrant->join_url;
        }

        $nameParts = preg_split('/\s+/', trim((string) $user->name), 2) ?: [];

        $response = $this->request('post', '/meetings/' . $session->zoom_meeting_id . '/registrants', [
            'email' => $user->email,
            'first_name' => $nameParts[0] ?? $user->name,
            'last_name' => $nameParts[1] ?? 'User',
        ]);

        $registrant = SessionZoomRegistrant::create([
            'session_id' => $session->id,
            'user_id' => $user->id,
            'email' => $user->email,
            'zoom_registrant_id' => Arr::get($response, 'registrant_id'),
            'join_url' => Arr::get($response, 'join_url'),
        ]);

        return $registrant->join_url;
    }

    public function nextOccurrenceForSession(SessionSchedule $session, ?Carbon $now = null): Carbon
    {
        $timezone = $this->timezone();
        $now = ($now ?: Carbon::now($timezone))->copy()->timezone($timezone);
        $days = collect($session->day ?: [])
            ->filter(fn ($day) => isset(self::DAY_TO_ZOOM[$day]))
            ->values();

        if ($days->isEmpty()) {
            return Carbon::parse($now->toDateString() . ' ' . $session->from_time, $timezone);
        }

        $candidate = null;

        foreach (range(0, 7) as $offset) {
            $date = $now->copy()->startOfDay()->addDays($offset);
            if (!in_array($date->format('l'), $days->all(), true)) {
                continue;
            }

            $dateTime = Carbon::parse($date->toDateString() . ' ' . $session->from_time, $timezone);

            if ($offset === 0 && $dateTime->lt($now)) {
                continue;
            }

            $candidate = $dateTime;
            break;
        }

        return $candidate ?: Carbon::parse($now->toDateString() . ' ' . $session->from_time, $timezone);
    }

    public function occursOnDate(SessionSchedule $session, Carbon $date): bool
    {
        $days = $session->day ?: [];

        return in_array($date->copy()->timezone($this->timezone())->format('l'), $days, true);
    }

    public function occurrenceStartForDate(SessionSchedule $session, Carbon $date): Carbon
    {
        $date = $date->copy()->timezone($this->timezone());

        return Carbon::parse($date->toDateString() . ' ' . $session->from_time, $this->timezone());
    }

    public function reportParticipants(string $meetingId, ?string $nextPageToken = null): array
    {
        $query = [
            'page_size' => 300,
        ];

        if ($nextPageToken) {
            $query['next_page_token'] = $nextPageToken;
        }

        return $this->request('get', '/report/meetings/' . $meetingId . '/participants?' . http_build_query($query));
    }

    private function buildMeetingPayload(SessionSchedule $session): array
    {
        $startTime = $this->nextOccurrenceForSession($session)->copy()->timezone('UTC')->format('Y-m-d\TH:i:s\Z');
        $days = collect($session->day ?: [])
            ->map(fn ($day) => self::DAY_TO_ZOOM[$day] ?? null)
            ->filter()
            ->values();

        $duration = max(30, Carbon::parse($session->to_time)->diffInMinutes(Carbon::parse($session->from_time)));

        return [
            'topic' => $session->session_name,
            'type' => $days->isNotEmpty() ? 8 : 2,
            'start_time' => $startTime,
            'duration' => $duration,
            'timezone' => $this->timezone(),
            'agenda' => $session->remarks ?: $session->session_name,
            'recurrence' => $days->isNotEmpty() ? [
                'type' => 2,
                'repeat_interval' => 1,
                'weekly_days' => $days->implode(','),
                'end_times' => 50,
            ] : null,
            'settings' => [
                'host_video' => false,
                'participant_video' => true,
                'join_before_host' => true,
                'mute_upon_entry' => true,
                'approval_type' => 0,
                'registration_type' => 1,
                'audio' => 'voip',
                'auto_recording' => 'none',
                'waiting_room' => false,
                'meeting_authentication' => true,
            ],
        ];
    }

    private function request(string $method, string $uri, array $payload = []): array
    {
        $token = $this->getAccessToken();
        $url = rtrim((string) config('services.zoom.base_url'), '/') . $uri;

        $response = Http::withOptions(['verify' => false])
            ->withToken($token)
            ->acceptJson()
            ->send(strtoupper($method), $url, empty($payload) ? [] : ['json' => $payload]);

        if ($response->failed()) {
            $body = $response->json();
            $message = is_array($body)
                ? (string) Arr::get($body, 'message', $response->body())
                : $response->body();

            if ((int) Arr::get($body, 'code') === 4711) {
                if (str_starts_with($uri, '/report/meetings/')) {
                    throw new RuntimeException(
                        'Zoom attendance import is blocked. Add these Server-to-Server OAuth scopes and re-authorize the app: report:read:list_meeting_participants:admin. Original Zoom error: ' . $message
                    );
                }

                throw new RuntimeException(
                    'Zoom registrant link generation is blocked. Add these Server-to-Server OAuth scopes and re-authorize the app: meeting:write:registrant, meeting:write:registrant:admin. Original Zoom error: ' . $message
                );
            }

            throw new RuntimeException('Zoom API request failed: ' . $message);
        }

        return $response->json() ?: [];
    }

    private function getAccessToken(): string
    {
        $clientId = (string) config('services.zoom.client_id');
        $clientSecret = (string) config('services.zoom.client_secret');
        $accountId = (string) config('services.zoom.account_id');

        if ($clientId === '' || $clientSecret === '' || $accountId === '') {
            throw new RuntimeException('Zoom credentials are missing.');
        }

        $response = Http::withOptions(['verify' => false])
            ->withBasicAuth($clientId, $clientSecret)
            ->asForm()
            ->post((string) config('services.zoom.oauth_url'), [
                'grant_type' => 'account_credentials',
                'account_id' => $accountId,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Unable to retrieve Zoom access token: ' . $response->body());
        }

        return (string) Arr::get($response->json(), 'access_token', '');
    }

    private function timezone(): string
    {
        return (string) config('services.zoom.timezone', 'Asia/Kolkata');
    }

    private function hostUserId(): string
    {
        return (string) config('services.zoom.user_id', 'me');
    }
}
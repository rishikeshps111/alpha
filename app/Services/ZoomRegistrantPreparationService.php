<?php

namespace App\Services;

use App\Models\SessionSchedule;
use App\Models\SessionZoomRegistrant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ZoomRegistrantPreparationService
{
    public function upcomingSessions(int $hours = 24): Collection
    {
        /** @var \Illuminate\Support\Collection<int, SessionSchedule> $sessions */
        $sessions = SessionSchedule::query()
            ->where('status', 1)
            ->whereNotNull('zoom_meeting_id')
            ->get()
            ->filter(function (SessionSchedule $session) use ($hours) {
                $nextOccurrence = app(ZoomSessionService::class)->nextOccurrenceForSession($session);
                $windowEndsAt = Carbon::now(config('services.zoom.timezone', 'Asia/Kolkata'))->addHours($hours);

                return $nextOccurrence->lessThanOrEqualTo($windowEndsAt);
            })
            ->values();

        return $sessions;
    }

    public function prepareUpcomingSessions(int $hours = 24, array $emails = [], int $limit = 0): array
    {
        $sessions = $this->upcomingSessions($hours);

        $totalPrepared = 0;
        $preparedSessions = [];

        foreach ($sessions as $session) {
            $result = $this->prepareSession($session, $emails, $limit);
            $totalPrepared += $result['prepared_count'];
            $preparedSessions[] = $result;
        }

        return [
            'prepared_count' => $totalPrepared,
            'sessions' => $preparedSessions,
        ];
    }

    public function prepareSession(SessionSchedule $session, array $emails = [], int $limit = 0): array
    {
        $users = $this->usersForPreparation($emails, $limit);
        $prepared = [];

        foreach ($users as $user) {
            $existing = SessionZoomRegistrant::query()
                ->where('session_id', $session->id)
                ->where('user_id', $user->id)
                ->first();

            $joinUrl = app(ZoomSessionService::class)->getJoinLinkForUser($session, $user);

            $prepared[] = [
                'user_id' => $user->id,
                'email' => $user->email,
                'join_url' => $joinUrl,
                'status' => $existing ? 'cached' : 'generated',
            ];
        }

        return [
            'session_id' => $session->id,
            'session_name' => $session->session_name,
            'prepared_count' => count($prepared),
            'users' => $prepared,
        ];
    }

    private function usersForPreparation(array $emails = [], int $limit = 0): Collection
    {
        $query = User::query()
            ->whereNotNull('email', 'and')
            ->where('email', '!=', '');

        if ($emails !== []) {
            $query->whereIn('email', $emails);
        } else {
            $query->where('status', 'Active');
        }

        $query->orderBy('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }
}
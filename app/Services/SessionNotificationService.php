<?php
namespace App\Services;
use App\Models\User;
use App\Models\Notification;
use App\Models\SessionSchedule;
use App\Models\SessionSetting;
use App\Models\Attendance;
use RuntimeException;
class SessionNotificationService
{
    private function storeSessionNotification(User $user, SessionSchedule $session, $occurrenceTime, string $type, string $title, string $message, $eventAt = null): Notification
    {
        $eventKey = sprintf(
            'session:%d:%s:%s',
            $session->id,
            $occurrenceTime->toDateString(),
            $type
        );

        return Notification::firstOrCreate(
            [
                'user_id' => $user->id,
                'event_key' => $eventKey,
            ],
            [
                'title' => $title,
                'message' => $message,
                'session_id' => $session->id,
                'event_at' => $eventAt ?? now('Asia/Kolkata'),
            ]
        );
    }

    public function refresh(User $authUser, ZoomSessionService $zoomSessionService, bool $includeJoinLinks = true): array
    {
        $deliveryWindow = app(\App\Services\NotificationDeliveryWindow::class);
        $setting = SessionSetting::first();
        $now = \Carbon\Carbon::now('Asia/Kolkata');
        if (!$deliveryWindow->bounds()) {
            return [];
        }
        $sessions = SessionSchedule::query()
            ->where(function ($query) use ($authUser) {
                // Discussion sessions: only for assigned users or creators
                $query->where(function ($q) use ($authUser) {
                    $q->where('session_type', 'discussion')
                        ->where(function ($inner) use ($authUser) {
                            $inner->whereJsonContains('selected_user_ids', $authUser->id)
                                ->orWhere('created_by', $authUser->id);
                        });
                })
                // Training/other sessions: show to assigned users or creators
                ->orWhere(function ($q) use ($authUser) {
                    $q->where('session_type', '!=', 'discussion')
                        ->where(function ($inner) use ($authUser) {
                            $inner->whereJsonContains('selected_user_ids', $authUser->id)
                                ->orWhere('created_by', $authUser->id);
                        });
                })
                // Also show training sessions that don't have explicit selection (general sessions)
                ->orWhere(function ($q) use ($authUser) {
                    $q->where('session_type', '!=', 'discussion')
                        ->whereNull('selected_user_ids');
                });
            })
            ->orderBy('from_time', 'desc')
            ->get();
        $sessionNotificationMeta = [];

        try {
            foreach ($sessions as $session) {
                if (!$zoomSessionService->occursOnDate($session, $now)) {
                    continue;
                }

                $sessionTime = $zoomSessionService->occurrenceStartForDate($session, $now);

                $beforeTime  = $sessionTime->copy()->subMinutes($setting->reminder_before);
                $afterTime   = $sessionTime->copy()->addMinutes($setting->reminder_after);
                $afterTime2  = $sessionTime->copy()->addMinutes($setting->reminder_after2);

                if (!$deliveryWindow->allows($beforeTime) && !$deliveryWindow->allows($sessionTime) && !$deliveryWindow->allows($afterTime) && !$deliveryWindow->allows($afterTime2)) continue;
                $joinUrl = null;
                $canJoin = false;

                if ($session->isDiscussionSession()) {
                    $joinUrl = $session->zoom_link;
                    $canJoin = (bool) $joinUrl;
                } elseif ($session->zoom_meeting_id && !empty($authUser->email)) {
                    $canJoin = true;
                    if ($includeJoinLinks) {
                        $joinUrl = $zoomSessionService->getJoinLinkForUser($session, $authUser);
                        $canJoin = (bool) $joinUrl;
                    }
                }

                if ($canJoin && $now->between($beforeTime, $sessionTime) && $deliveryWindow->allows($beforeTime)) {
                    $notification = $this->storeSessionNotification(
                        $authUser,
                        $session,
                        $sessionTime,
                        'before',
                        'Session Starting Soon',
                        'Session starts at ' . $sessionTime->format('h:i A'),
                        $beforeTime
                    );
                    $sessionNotificationMeta[$notification->id] = [
                        'title' => 'Session Starting Soon',
                        'message' => 'Session starts at ' . $sessionTime->format('h:i A'),
                        'session_id' => $session->id,
                        'session_time' => $sessionTime->format('h:i A'),
                        'zoom_link'   => $joinUrl,
                        'show_join' => true,
                        'type' => 'before'
                    ];
                } elseif ($canJoin && $now->between($sessionTime, $afterTime) && $deliveryWindow->allows($sessionTime)) {
                    $notification = $this->storeSessionNotification(
                        $authUser,
                        $session,
                        $sessionTime,
                        'live',
                        'Session Started',
                        'Session is now live',
                        $sessionTime
                    );
                    $sessionNotificationMeta[$notification->id] = [
                        'title' => 'Session Started',
                        'message' => 'Session is now live',
                        'session_id' => $session->id,
                        'session_time' => $sessionTime->format('h:i A'),
                        'zoom_link'   => $joinUrl,
                        'show_join' => true,
                        'type' => 'live'
                    ];
                } elseif ($canJoin && $now->between($afterTime, $afterTime2) && $deliveryWindow->allows($afterTime)) {
                    $notification = $this->storeSessionNotification(
                        $authUser,
                        $session,
                        $sessionTime,
                        'reminder',
                        'Last Reminder',
                        'Don’t miss your ongoing session',
                        $afterTime
                    );
                    $sessionNotificationMeta[$notification->id] = [
                        'title' => 'Last Reminder',
                        'message' => 'Don’t miss your ongoing session',
                        'session_id' => $session->id,
                        'session_time' => $sessionTime->format('h:i A'),
                        'zoom_link'   => $joinUrl,
                        'show_join' => true,
                        'type' => 'reminder'
                    ];
                } elseif ($now->gt($afterTime2) && $deliveryWindow->allows($afterTime2)) {
                    $notification = $this->storeSessionNotification(
                        $authUser,
                        $session,
                        $sessionTime,
                        'absent',
                        'Missed Session',
                        'You did not attend the session',
                        $afterTime2
                    );
                    $sessionNotificationMeta[$notification->id] = [
                        'title' => 'Missed Session',
                        'message' => 'You did not attend the session',
                        'session_id' => $session->id,
                        'session_time' => $sessionTime->format('h:i A'),
                        'show_join' => false,
                        'type' => 'absent'
                    ];
                }
            }
        } catch (RuntimeException $exception) { throw $exception; }

        $attendanceCount = Attendance::where('user_id', $authUser->id)
            ->where('status', 'Full')
            ->count();

        $alreadyNotified = Notification::where('user_id', $authUser->id)
            ->where('title', 'Milestone Achieved')
            ->exists();

        $milestoneAt = $attendanceCount >= 50 ? Attendance::where('user_id', $authUser->id)->where('status', 'Full')->orderBy('id')->skip(49)->first()?->created_at : null;
        if ($attendanceCount >= 50 && !$alreadyNotified && $deliveryWindow->allows($milestoneAt)) {

            Notification::firstOrCreate(['user_id'=>$authUser->id,'event_key'=>'milestone:attendance:50'],[
                'title' => 'Milestone Achieved',
                'event_at' => $milestoneAt,
                'message' => 'You reached 50 attendance 🎉'
            ]);
        }

        return $sessionNotificationMeta;
    }
}

<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class NewUserNotificationService
{
    public function notify(User $user): void
    {
        DB::transaction(function () use ($user) {
            $recipients = User::query()
                ->whereIn('id', array_filter([$user->upline_id]))
                ->where('id', '!=', $user->id)
                ->get();

            foreach ($recipients as $recipient) {
                Notification::create([
                    'user_id' => $recipient->id,
                    'title' => 'New Member Joined',
                    'message' => $user->name . ' has joined under your team.',
                ]);
            }

            $upline = $recipients->first();
            Notification::create([
                'user_id' => $user->id,
                'title' => 'Welcome',
                'message' => 'You have successfully registered under the team.' . ($upline ? ' ' . $upline->name : ''),
            ]);
        });
    }
}

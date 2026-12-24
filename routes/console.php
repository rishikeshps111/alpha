<?php

use App\Jobs\PrepareSessionZoomLinks;
use App\Jobs\SyncSessionAttendanceReport;
use App\Models\SessionSchedule;
use App\Models\MuxVideo;
use App\Models\Banner;
use App\Models\User;
use App\Models\FollowUpPasscode;
use App\Services\MuxService;
use App\Services\ZoomAttendanceReportService;
use App\Services\ZoomRegistrantPreparationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Log;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('zoom:sync-attendance-events {sessionId}', function (int $sessionId) {
    $session = SessionSchedule::query()->findOrFail($sessionId);
    $created = app(ZoomAttendanceReportService::class)->syncSession($session);

    $this->info("Imported {$created} attendance event(s) for session {$session->id}.");
})->purpose('Import Zoom participant check-in and check-out events for a session.');

Artisan::command('zoom:dispatch-attendance-syncs {--days=7}', function () {
    $days = (int) $this->option('days');
    /** @var ZoomAttendanceReportService $attendanceService */
    $attendanceService = app(ZoomAttendanceReportService::class);
    $pending = $attendanceService->pendingSyncs($days);

    foreach ($pending as $item) {
        SyncSessionAttendanceReport::dispatch($item['session_id'], $item['occurrence_date']);
    }

    $this->info('Queued attendance sync for ' . $pending->count() . ' pending session date(s) on queue zoom-attendance.');
})->purpose('Queue attendance sync jobs for ended sessions whose reports are not yet synced.');

Artisan::command('zoom:prepare-session-links {sessionId?} {--emails=*} {--limit=0} {--hours=24}', function (?int $sessionId = null) {
    $emails = array_values(array_filter((array) $this->option('emails')));
    $limit = (int) $this->option('limit');

    if ($sessionId) {
        $session = SessionSchedule::query()->findOrFail($sessionId);
        PrepareSessionZoomLinks::dispatch($session->id, $emails, $limit);

        $this->info("Queued Zoom link preparation for session {$session->session_name} on queue zoom-links.");

        return;
    }

    $hours = (int) $this->option('hours');
    /** @var ZoomRegistrantPreparationService $preparationService */
    $preparationService = app(ZoomRegistrantPreparationService::class);
    $sessions = $preparationService->upcomingSessions($hours);

    foreach ($sessions as $session) {
        PrepareSessionZoomLinks::dispatch($session->id, $emails, $limit);
    }

    $this->info('Queued Zoom link preparation for ' . $sessions->count() . ' session(s) on queue zoom-links.');
})->purpose('Pre-generate personal Zoom links for upcoming sessions.');

Artisan::command('mux:regenerate-tokens', function (MuxService $mux) {
    $videos = MuxVideo::query()->where('status', 'ready')->whereNotNull('mux_playback_id')->get();
    $updated = 0;

    foreach ($videos as $video) {
        try {
            $tokenData = $mux->generatePlaybackToken($video->mux_playback_id);
            $video->update([
                'playback_token' => $tokenData['token'],
                'token_expires_at' => $tokenData['expires_at'],
            ]);
            $updated++;
        } catch (\Throwable $e) {
            Log::warning("Token regen failed for video #{$video->id}: " . $e->getMessage());
        }
    }

    $this->info("Successfully regenerated tokens for {$updated} video(s).");
})->purpose('Regenerate playback tokens for all ready Mux videos.');

Artisan::command('banners:deactivate-expired', function () {
    $count = Banner::query()
        ->where('status', 'approved')
        ->where('updated_at', '<=', now()->subDays(4))
        ->update(['status' => 'inactive']);

    $this->info("Deactivated {$count} expired banners.");
})->purpose('Deactivate banners approved more than 4 days ago.');

Artisan::command('users:reset-colors', function () {
    $count = User::query()
        ->whereIn('user_color', ['red', 'green', 'Red', 'Green'])
        ->update(['user_color' => 'none']);

    $this->info("Reset the colour for {$count} user(s).");
})->purpose('Clear monthly Red and Green user colour flags.');

Schedule::command('zoom:prepare-session-links --hours=24')->hourly();
Schedule::command('zoom:dispatch-attendance-syncs --days=7')->everyFifteenMinutes();
// Refresh playback tokens at 10 PM IST; dashboard counts include the whole IST date.
Schedule::command('mux:regenerate-tokens')->dailyAt('22:00')->timezone('Asia/Kolkata');
Schedule::command('banners:deactivate-expired')->hourly();
// Reset colours at the actual end of each calendar month.  The hosting cron
// already runs `schedule:run` every minute, so Laravel dispatches this once.
Schedule::command('users:reset-colors')->lastDayOfMonth('23:55')->timezone('Asia/Kolkata');


Artisan::command('mobile:sync-notifications', function () {
    $count = 0;
    User::whereIn('status', ['Active', 'active'])->orderBy('id')->chunkById(100, function ($users) use (&$count) {
        foreach ($users as $user) {
            app(\App\Services\MobileNotificationService::class)->sync($user);
            $count++;
        }
    });
    $this->info('Synced in-app inboxes for '.$count.' users. No push messages sent.');
})->purpose('Persist due alarms, announcement notifications, daily quiz reminders and weekly report notices.');
Schedule::command('mobile:sync-notifications')->everyMinute()->withoutOverlapping()->timezone('Asia/Kolkata');

Artisan::command('mobile:dispatch-push {--limit=500}', function () {
    $result=app(\App\Services\MobilePushDispatcher::class)->run((int)$this->option('limit'));
    $this->info(json_encode($result));
})->purpose('Send eligible current-day mobile notifications through Firebase HTTP v1.');
// Process a full due cohort in the same scheduler pass.  Independent alarms
// have a five-minute validity window, so a 100-message cap can make later
// registered devices miss their configured alarm time.
Schedule::command('mobile:dispatch-push --limit=500')->everyMinute()->withoutOverlapping()->timezone('Asia/Kolkata');

Artisan::command('lucky-draw:finalize-due', function (\App\Services\LuckyDrawFinalizer $finalizer) {
    $this->info('Finalized '.$finalizer->finalizeDue().' due Lucky Draw(s).');
})->purpose('Finalize due Lucky Draw wheels and winners.');
Schedule::command('lucky-draw:finalize-due')->everyMinute()->withoutOverlapping()->timezone('Asia/Kolkata');

Artisan::command('follow-up:rotate-passcode', function () {
    FollowUpPasscode::updateOrCreate(['key' => 'shared'], ['passcode' => (string) random_int(100000, 999999)]);
    $this->info('Shared Follow Up passcode generated.');
})->purpose('Generate the daily shared Follow Up passcode.');
Schedule::command('follow-up:rotate-passcode')->dailyAt('04:00')->timezone('Asia/Kolkata')->withoutOverlapping();

Artisan::command('mobile:enable-push {project}', function () {
    try {
        $settings=app(\App\Services\PushActivationService::class)->activate($this->argument('project'));
        $this->info(json_encode(['enabled'=>true,'project_id'=>$settings->project_id,'activated_at_utc'=>$settings->activated_at_utc]));
    } catch (\RuntimeException $e) { $this->error($e->getMessage()); return 1; }
})->purpose('Verify private server credentials and activate new notifications without replaying a backlog.');
Artisan::command('mobile:push-status', function () {
    $settings=app(\App\Services\MobilePushDispatcher::class)->settings();
    $this->info(json_encode(['enabled'=>(bool)($settings->enabled??false),'project_id'=>$settings->project_id??null,'activated_at_utc'=>$settings->activated_at_utc??null]));
})->purpose('Show non-secret Firebase push configuration status.');

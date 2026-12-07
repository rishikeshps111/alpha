<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\ZoomWebhookController;
use App\Http\Controllers\Api\FlashNewsApiController;
use App\Http\Controllers\Api\PrimeMeetingApiController;
use App\Http\Controllers\Api\GridMessageController;
use App\Http\Controllers\Api\UserEmojiController;
use App\Http\Controllers\Api\RegistrationAppController;
use App\Http\Controllers\Api\AnnouncementApiController;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/signup', [AuthController::class, 'signup']);
Route::post('/zoom/webhook', [ZoomWebhookController::class, 'handle']);
Route::post('/mux/webhook', [\App\Http\Controllers\Admin\MuxVideoController::class, 'webhook']);
Route::post('/send-otp-email', [AuthController::class, 'sendOtpEmail']);
Route::post('/send-otp-mobile', [AuthController::class, 'sendOtpMobile']);
Route::post('/verify-otp-mobile', [AuthController::class, 'verifyOtpMobile']);
Route::post('/reset-password-mobile', [AuthController::class, 'resetPasswordMobile']);
Route::post('/verify-otp-email', [AuthController::class, 'verifyOtpEmail']);
Route::post('/reset-password-email', [AuthController::class, 'resetPasswordEmail']);
Route::get('/flash-news', [FlashNewsApiController::class, 'index']);
Route::get('/announcements', [AnnouncementApiController::class, 'index']);
Route::get('/announcements/{announcement}', [AnnouncementApiController::class, 'show']);
Route::get('/prime-meeting', [PrimeMeetingApiController::class, 'index']);
Route::get('/app-branding', [AuthController::class, 'appBranding']);

Route::get('/director', [AuthController::class, 'director']);
Route::get('/skill-levels', [AuthController::class, 'skillLevel']);
Route::get('/level', [AuthController::class, 'level']);
Route::get('/line', [AuthController::class, 'line']);
Route::get('/upline', [AuthController::class, 'upline'])->middleware('api.auth');
Route::get('/star', [AuthController::class, 'roles']);
Route::get('/star-above-director/list', [AuthController::class, 'starAboveDirectors']);
Route::get('/sponsors', [AuthController::class, 'getSponsors'])->middleware('api.auth');

// Public Registration App APIs
Route::post('/registration-app', [RegistrationAppController::class, 'store'])->middleware('throttle:20,1,registration-start');
Route::get('/registration-app/states', [RegistrationAppController::class, 'states']);
Route::get('/registration-app/states/{state}/districts', [RegistrationAppController::class, 'districts']);
Route::get('/registration-app/languages', [RegistrationAppController::class, 'languages']);

Route::prefix('registration-app')->middleware(\App\Http\Middleware\RegistrationGuestAccess::class)
    ->controller(\App\Http\Controllers\Api\RegistrationExperienceController::class)->group(function () {
        Route::get('/me', 'me');
        Route::patch('/profile', 'profile')->middleware('throttle:30,1,registration-profile');
        Route::delete('/session', 'logout');
    });

Route::prefix('registration-app')->middleware(\App\Http\Middleware\RegistrationGuestAccess::class.':optional')
    ->controller(\App\Http\Controllers\Api\RegistrationExperienceController::class)->group(function () {
        Route::post('/experience-centre/unlock', 'unlock')->middleware('throttle:10,1,registration-unlock');
        Route::get('/video', 'video')->middleware('throttle:30,1,registration-video');
        Route::post('/documents', 'documents')->middleware('throttle:15,1,registration-documents');
    });

    
Route::middleware('api.auth')->group(function () {
    Route::get('/lucky-draws/games', [\App\Http\Controllers\Api\LuckyDrawApiController::class, 'games']);
    Route::get('/lucky-draws/next-date', [\App\Http\Controllers\Api\LuckyDrawApiController::class, 'nextDate']);
    Route::get('/lucky-draws/winners-history', [\App\Http\Controllers\Api\LuckyDrawApiController::class, 'winnersHistory']);
    Route::get('/lucky-draws', [\App\Http\Controllers\Api\LuckyDrawApiController::class, 'index']);
    Route::get('/lucky-draws/{schedule}', [\App\Http\Controllers\Api\LuckyDrawApiController::class, 'show']);
    Route::post('/lucky-draws/{schedule}/entries', [\App\Http\Controllers\Api\LuckyDrawApiController::class, 'enter']);
    Route::get('/lucky-draws/{schedule}/wheel', [\App\Http\Controllers\Api\LuckyDrawApiController::class, 'wheel']);

    Route::put('/devices/current', [\App\Http\Controllers\Api\DeviceController::class, 'update']);
    Route::get('/independent-alarms', fn (Request $request, \App\Services\AppTimingService $timing) => response()->json(['status' => true, 'timezone' => 'Asia/Kolkata', 'data' => $timing->alarms($request->user())]));
    Route::get('/daily-days/current', [\App\Http\Controllers\Api\DailyLevelApiController::class, 'current']);
    Route::post('/daily-days/attempts', [\App\Http\Controllers\Api\DailyLevelApiController::class, 'submit']);
    Route::get('/daily-days/history', [\App\Http\Controllers\Api\DailyLevelApiController::class, 'history']);
    Route::get('/daily-days/reports', [\App\Http\Controllers\Api\QuizReportController::class, 'index']);
    Route::get('/daily-days/reports/download', [\App\Http\Controllers\Api\QuizReportController::class, 'download']);

    Route::get('/app-timing', [\App\Http\Controllers\Api\AppTimingController::class, 'index']);
    Route::get('/independent-alarm', [\App\Http\Controllers\Api\AppTimingController::class, 'alarm']);
    Route::get('/daily-levels/current', [\App\Http\Controllers\Api\DailyLevelApiController::class, 'current']);
    Route::post('/daily-levels/attempts', [\App\Http\Controllers\Api\DailyLevelApiController::class, 'submit']);
    Route::get('/daily-levels/history', [\App\Http\Controllers\Api\DailyLevelApiController::class, 'history']);
    Route::get('/homepage', [AuthController::class, 'homepage']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/status-overview', [AuthController::class, 'statusOverview']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::get('/edit-profile', [AuthController::class, 'edit_profile']);
    Route::post('/update-profile', [AuthController::class, 'updateProfile']);
    Route::get('/prime-meeting-user', [PrimeMeetingApiController::class, 'userMeeting']);
    Route::post('/prime-meeting-user', [PrimeMeetingApiController::class, 'store']);
    Route::put('/prime-meeting-user', [PrimeMeetingApiController::class, 'update']);
    Route::delete('/prime-meeting-user', [PrimeMeetingApiController::class, 'destroy']);

    Route::get('/photo-display/list', [AuthController::class, 'photoDisplay']);
    Route::get('/photo-display/{id}', [AuthController::class, 'photoDisplayView']);
    Route::get('/photo-display-2/list', [AuthController::class, 'photoDisplay2']);
    Route::get('/photo-display-2/{id}', [AuthController::class, 'photoDisplay2View']);
    Route::get('/catalog-gallery/list', [AuthController::class, 'catalogGallery']);
    Route::get('/catalog-gallery/{id}', [AuthController::class, 'catalogGalleryView']);
    Route::get('/day-reminders', [AuthController::class, 'dayReminders']);
    Route::get('/banner-category/list', [BannerController::class, 'categories']);
    Route::get('/banner-template/list', [BannerController::class, 'templates']);
    Route::get('/banner/consistency-modes', [BannerController::class, 'consistencyModes']);
    Route::get('/banner/pv-options', [BannerController::class, 'pvOptions']);
    Route::get('/banner/income-systems', [BannerController::class, 'incomeSystems']);
    Route::get('/banner/income-templates', [BannerController::class, 'incomeTemplates']);
    Route::get('/banner/mode-achievements', [BannerController::class, 'modeAchievements']);
    Route::get('/banner/level-achievements', [BannerController::class, 'levelAchievements']);
    Route::get('/banner/form-schema', [BannerController::class, 'formSchema']);
    Route::get('/banner/distributors', [BannerController::class, 'distributors']);
    Route::get('/banner/list', [BannerController::class, 'index']);
    Route::post('/banner/preview', [BannerController::class, 'preview']);
    Route::post('/banner', [BannerController::class, 'store']);
    Route::get('/banner/{id}', [BannerController::class, 'show']);
    Route::post('/banner/{id}', [BannerController::class, 'update']);
    Route::delete('/banner/{id}', [BannerController::class, 'destroy']);
    Route::post('/banner/{id}/like', [BannerController::class, 'like']);
    Route::get('/discussion-sessions', [AuthController::class, 'discussionSessions']);
    Route::post('/discussion-sessions', [AuthController::class, 'createDiscussionSession']);
    Route::get('/discussion-sessions/{id}', [AuthController::class, 'discussionSessionView']);
    Route::post('/discussion-sessions/{id}', [AuthController::class, 'updateDiscussionSession']);
    Route::delete('/discussion-sessions/{id}', [AuthController::class, 'deleteDiscussionSession']);
    Route::get('/session-title/list', [AuthController::class, 'sessionTitles']);
    Route::get('/supplements-alarm/list', [AuthController::class, 'supplementsAlarm']);
    Route::post('/supplements-alarm', [AuthController::class, 'createSupplementAlarm']);
    Route::get('/supplements-alarm/{id}', [AuthController::class, 'supplementsAlarmView']);
    Route::post('/supplements-alarm/{id}', [AuthController::class, 'updateSupplementAlarm']);
    Route::delete('/supplements-alarm/{id}', [AuthController::class, 'deleteSupplementAlarm']);
    Route::get('/report/list', [AuthController::class, 'reportList']);
    Route::get('/report/{id}/download-csv', [AuthController::class, 'downloadReportCsv']);
    Route::get('/report/{id}', [AuthController::class, 'reportView']);
    Route::post('/report/{id}/upload-file', [AuthController::class, 'uploadReportFile']);
    
    Route::get('/team', [AuthController::class, 'team']);
    Route::get('/team/search', [AuthController::class, 'searchTeam']);
    Route::get('/team/members/{id}', [AuthController::class, 'teamMembers']);
    Route::get('/team/filter-by-line/{line}', [AuthController::class, 'teamFilterByLine']);
    Route::post('/team/create', [AuthController::class, 'createTeam']);
    Route::get('/team/{id}/edit', [AuthController::class, 'editTeam']);
    Route::post('/team/{id}/update', [AuthController::class, 'updateTeam']);
    Route::delete('/team/{id}', [AuthController::class, 'deleteTeam']);
    
    Route::get('/jump-in', [AuthController::class, 'jumpInOptions']);
    
    Route::post('/team/add-member', [AuthController::class, 'addMember']);
    Route::get('/content/list', [AuthController::class, 'getContent']);
    Route::get('/content/list/search', [AuthController::class, 'getContentSearch']);
    Route::post('/content/{id}/play', [AuthController::class, 'logPlay']);
    Route::get('/session', [AuthController::class, 'session']);
    Route::post('/team/toggle-status', [AuthController::class, 'toggleStatus']);
    
    Route::get('/upcoming-sessions', [AuthController::class, 'upcomingSessions']);
    Route::get('/session-attendance-counts', [AuthController::class, 'sessionAttendanceCounts']);
    Route::post('/user/color', [AuthController::class, 'updateUserColor']);
    Route::get('/user/color/list', [AuthController::class, 'getUserColorList']);
    Route::match(['post', 'patch'], '/user/status', [AuthController::class, 'userStatus']);
    Route::post('/session/join', [AuthController::class, 'joinSession']);
    Route::post('/session/complete', [AuthController::class, 'completeSession']);
    Route::get('/session/attendance-checkpoints', [AuthController::class, 'attendanceCheckpoints']);
    Route::get('/prime-meeting/attendance-checkpoints', [AuthController::class, 'attendanceCheckpoints']);
    Route::post('/prime-meeting/{primeMeeting}/attendance-checkpoints', [AuthController::class, 'recordAttendanceCheckpoint']);
    Route::get('/danger-zone', [AuthController::class, 'dangerZone']);
    
    Route::get('/session-reminder', [AuthController::class, 'sessionReminder']);
    Route::get('/session-notification', [AuthController::class, 'sessionNotification']);
    Route::post('/morning-meeting', [AuthController::class, 'storeMorningMeeting']);
    Route::get('/morning-meeting', [AuthController::class, 'getMorningMeeting']);

    Route::post('/grid-message', [GridMessageController::class, 'store']);
    Route::get('/grid-messages', [GridMessageController::class, 'index']);
    Route::post('/user-emojis', [UserEmojiController::class, 'store']);
    Route::get('/user-emojis', [UserEmojiController::class, 'index']);
    Route::get('/emojis', [UserEmojiController::class, 'masterList']);
});

 

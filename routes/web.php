<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BannerSettingController;
use App\Http\Controllers\Admin\BannerTemplateSettingController;
use App\Http\Controllers\Admin\CatalogGalleryController;
use App\Http\Controllers\Admin\CMSController;
use App\Http\Controllers\Admin\ContentManagementController;
use App\Http\Controllers\Admin\DisplayController;
use App\Http\Controllers\Admin\FAQController;
use App\Http\Controllers\Admin\FlashNewsController;
use App\Http\Controllers\Admin\GeneralSettingController;
use App\Http\Controllers\Admin\LevelController;
use App\Http\Controllers\Admin\LineController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MuxVideoController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PrimeMeetingController;
use App\Http\Controllers\Admin\RegistrationAppController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SessionScheduleController;
use App\Http\Controllers\Admin\SessionSettingController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\SupplementsAlarmController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TypeController;
use App\Http\Controllers\Admin\UpLineController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkVideosController as AdminWorkVideosController;
use App\Http\Controllers\Admin\ZoomSettingController;
use App\Http\Controllers\AuthController as ControllersAuthController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\WorkVideosController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', [FrontendController::class, 'home'])->name('home');
Route::get('/registration-share/{token}', [\App\Http\Controllers\RegistrationShareController::class, 'show'])
    ->where('token', '[a-f0-9]{64}')->name('registration-share.show');
Route::patch('/registration-share/{token}/registrations/{registration}/status', [\App\Http\Controllers\RegistrationShareController::class, 'updateStatus'])
    ->where('token', '[a-f0-9]{64}')->name('registration-share.status');
Route::get('about-us', [FrontendController::class, 'aboutus'])->name('aboutus');
//  Route::get('about-us', [FrontendController::class, 'aboutus'])->name('aboutus');
 Route::get('jobs', [FrontendController::class, 'jobs'])->name('jobs');
 Route::get('job-detail/{id}', [FrontendController::class, 'job_detail'])->name('job_detail');
 Route::get('companies', [FrontendController::class, 'companies'])->name('companies');
 Route::get('/get-states/{country_id}', [FrontendController::class, 'getStates']);
Route::get('/get-cities/{state_id}', [FrontendController::class, 'getCities']);
Route::get('/search-location', [FrontendController::class, 'searchLocation']);

 Route::get('company-detail/{id}', [FrontendController::class, 'company_detail'])->name('company_detail');
 Route::get('contact-us', [FrontendController::class, 'contactus'])->name('contactus');
 Route::post('/contact', [FrontendController::class, 'contact_store'])->name('contact.store');
 
 Route::get('categories', [FrontendController::class, 'categories'])->name('categories');
 
 Route::get('auth', [ControllersAuthController::class, 'auth'])->name('auth');
 Route::post('/signup', [ControllersAuthController::class, 'signup'])->name('signup');
 Route::post('/signin', [ControllersAuthController::class, 'signin'])->name('signin');
 Route::get('forgot-password', [ControllersAuthController::class, 'forgot_password'])->name('forgot_password');
 Route::post('/forgot-password', [ControllersAuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password', [ControllersAuthController::class, 'showResetForm'])->name('password.resetform');
Route::post('/reset-password', [ControllersAuthController::class, 'resetPasswordWithCode'])->name('password.resetcode');

Route::get('/privacy-policy', [FrontendController::class, 'cmspage'])
    ->defaults('slug', 'privacy-policy')
    ->name('privacy.policy');
Route::get('/wfh-privacy-policy', [FrontendController::class, 'wfhCmsPage'])
    ->name('wfh.privacy.policy');
    
 Route::get('cms/{slug}', [FrontendController::class, 'cmspage'])->name('cms.page');
 
 Route::post('/logout', function () {Auth::logout();return redirect('/');})->name('logout');
 
Route::post('job/favourite/{id}', [HomeController::class, 'toggleFavourite'])->name('job.favourite');
    Route::get('/public-profile/{id}', [HomeController::class, 'public_profile'])->name('public_profile');

 Route::middleware('auth')->group(function () {
    Route::get('/profile', [HomeController::class, 'account'])->name('account');
    Route::post('/profile/update', [HomeController::class, 'updateProfile'])->name('profile.update');
    Route::post('/toggle-open-to-work', [HomeController::class, 'toggleOpenToWork'])->name('toggle_open_to_work');
    
    Route::get('/build-resume', [HomeController::class, 'build_resume'])->name('build_resume');
    Route::post('/project/store', [HomeController::class, 'projectStore'])->name('project.store');
    Route::post('/project/update/{id}', [HomeController::class, 'projectUpdate'])->name('project.update');
    Route::get('/project/edit/{id}', [HomeController::class, 'projectEdit'])->name('project.edit');
    Route::delete('/project/delete/{id}', [HomeController::class, 'projectDelete'])->name('project.delete');

    Route::post('/experience/store', [HomeController::class, 'experienceStore'])->name('experience.store');
    Route::post('/experience/update/{id}', [HomeController::class, 'experienceUpdate'])->name('experience.update');
    Route::get('/experience/edit/{id}', [HomeController::class, 'experienceEdit'])->name('experience.edit');
    Route::delete('/experience/delete/{id}', [HomeController::class, 'experienceDelete'])->name('experience.delete');

    Route::post('/skills/store', [HomeController::class, 'storeSkill'])->name('skills.store');
    Route::get('/skills/edit/{id}', [HomeController::class, 'editSkill'])->name('skills.edit');
    Route::delete('/skills/delete/{id}', [HomeController::class, 'deleteSkill'])->name('skills.delete');

    Route::post('/educations/store', [HomeController::class, 'storeEducation'])->name('educations.store');
    Route::get('/educations/edit/{id}', [HomeController::class, 'editEducation'])->name('educations.edit');
    Route::delete('/educations/delete/{id}', [HomeController::class, 'deleteEducation'])->name('educations.delete');

    Route::post('/languages/store', [HomeController::class, 'storeLanguage'])->name('languages.store');
    Route::get('/languages/edit/{id}', [HomeController::class, 'editLanguage'])->name('languages.edit');
    Route::delete('/languages/delete/{id}', [HomeController::class, 'deleteLanguage'])->name('languages.delete');

    Route::post('/cvs/store', [HomeController::class, 'storeCv'])->name('cvs.store');
    Route::get('/cvs/edit/{id}', [HomeController::class, 'editCv'])->name('cvs.edit');
    Route::delete('/cvs/delete/{id}', [HomeController::class, 'deleteCv'])->name('cvs.delete');
    Route::get('/download-default-cv', [HomeController::class, 'downloadDefaultCv'])->name('download_default_cv');
    
    Route::get('/my-favourite/jobs', [HomeController::class, 'favourite_job'])->name('my-favourite.jobs');
    Route::post('/job/apply/{id}', [HomeController::class, 'applyJob'])->name('job.apply');
    Route::get('/my-job-applications', [HomeController::class, 'job_application'])->name('my-job_application');

});

Route::get('watch/{mux_video}', [MuxVideoController::class, 'publicWatch'])->name('mux-videos.public-watch');
Route::post('watch/{mux_video}/authorize', [MuxVideoController::class, 'publicWatchAuthorize'])->name('mux-videos.public-watch.authorize');

Route::prefix('follow-up')->name('follow-up.')->group(function () {
    Route::get('/program/share', [\App\Http\Controllers\FollowUp\ProgramController::class, 'shareCurrent'])->name('program.share-current');
    Route::get('/program/share/{token}', [\App\Http\Controllers\FollowUp\ProgramController::class, 'share'])->name('program.share');
    Route::prefix('program')->name('program.')->group(function () {
        Route::get('/', [\App\Http\Controllers\FollowUp\ProgramController::class, 'index'])->name('index');
        Route::post('/lookup', [\App\Http\Controllers\FollowUp\ProgramController::class, 'lookup'])->name('lookup');
        Route::post('/join', [\App\Http\Controllers\FollowUp\ProgramController::class, 'join'])->name('join');
        Route::get('/verify', [\App\Http\Controllers\FollowUp\ProgramController::class, 'verify'])->name('verify');
        Route::post('/complete', [\App\Http\Controllers\FollowUp\ProgramController::class, 'complete'])->name('complete');
        Route::get('/day/{day}/completed', [\App\Http\Controllers\FollowUp\ProgramController::class, 'completion'])->whereNumber('day')->name('completion');
        Route::get('/finished', [\App\Http\Controllers\FollowUp\ProgramController::class, 'finished'])->name('finished');
        Route::get('/download', [\App\Http\Controllers\FollowUp\ProgramController::class, 'download'])->name('download');
    });
    Route::get('/hr/login', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'login'])->name('hr.login');
    Route::post('/hr/login', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'authenticate'])->name('hr.login.submit');
    Route::middleware('follow-up.hr.auth')->prefix('hr')->name('hr.')->group(function () {
        Route::post('/logout', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'logout'])->name('logout');
        Route::post('/back-to-admin', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'returnToAdmin'])->name('back-to-admin');
        Route::get('/check-now', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'checkNow'])->name('check-now');
        Route::patch('/check-now/{assignment}/reviewed', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'saveCheckNowReviewed'])->name('check-now.reviewed');
        Route::patch('/check-now/{assignment}/mark', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'saveCheckNowMark'])->name('check-now.mark');
        Route::get('/edit', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'editLinks'])->name('edit');
        Route::put('/edit', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'updateLinks'])->name('edit.update');
        Route::get('/line-settings', [\App\Http\Controllers\FollowUp\HrLineController::class, 'index'])->name('lines.index');
        Route::post('/line-settings', [\App\Http\Controllers\FollowUp\HrLineController::class, 'store'])->name('lines.store');
        Route::put('/line-settings/{line}', [\App\Http\Controllers\FollowUp\HrLineController::class, 'update'])->name('lines.update');
        Route::delete('/line-settings/{line}', [\App\Http\Controllers\FollowUp\HrLineController::class, 'destroy'])->name('lines.destroy');
        Route::get('/team-pv-list', [\App\Http\Controllers\FollowUp\HrTeamPvController::class, 'index'])->name('team-pv.index');
        Route::post('/team-pv-list', [\App\Http\Controllers\FollowUp\HrTeamPvController::class, 'store'])->name('team-pv.store');
        Route::get('/team-pv-list/{teamPv}', [\App\Http\Controllers\FollowUp\HrTeamPvController::class, 'show'])->name('team-pv.show');
        Route::put('/team-pv-list/{teamPv}', [\App\Http\Controllers\FollowUp\HrTeamPvController::class, 'update'])->name('team-pv.update');
        Route::get('/create-new-id/users', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'searchUsers'])->name('create-new-id.users');
        Route::get('/create-new-id', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'index'])->name('create-new-id.index');
        Route::post('/create-new-id', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'store'])->name('create-new-id.store');
        Route::get('/create-new-id/{assignment}', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'show'])->name('create-new-id.show');
        Route::put('/create-new-id/{assignment}', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'update'])->name('create-new-id.update');
        Route::patch('/create-new-id/{assignment}/status', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'updateAssignmentStatus'])->name('create-new-id.status');
        Route::delete('/create-new-id/{assignment}', [\App\Http\Controllers\FollowUp\HrPortalController::class, 'destroy'])->name('create-new-id.destroy');
    });
    Route::get('/login', [\App\Http\Controllers\FollowUp\PortalController::class, 'login'])->name('login');
    Route::post('/login', [\App\Http\Controllers\FollowUp\PortalController::class, 'authenticate'])->name('login.submit');
    Route::middleware('follow-up.auth')->group(function () {
        Route::post('/logout', [\App\Http\Controllers\FollowUp\PortalController::class, 'logout'])->name('logout');
        Route::post('/back-to-admin', [\App\Http\Controllers\FollowUp\PortalController::class, 'returnToAdmin'])->name('back-to-admin');
        Route::get('/hrs/users', [\App\Http\Controllers\FollowUp\PortalController::class, 'searchUsers'])->name('hrs.users');
        Route::get('/hrs', [\App\Http\Controllers\FollowUp\PortalController::class, 'index'])->name('hrs.index');
        Route::post('/hrs', [\App\Http\Controllers\FollowUp\PortalController::class, 'store'])->name('hrs.store');
        Route::post('/hrs/{hr}/enter', [\App\Http\Controllers\FollowUp\PortalController::class, 'enterHr'])->name('hrs.enter');
        Route::get('/hrs/{hr}', [\App\Http\Controllers\FollowUp\PortalController::class, 'show'])->name('hrs.show');
        Route::put('/hrs/{hr}', [\App\Http\Controllers\FollowUp\PortalController::class, 'update'])->name('hrs.update');
        Route::delete('/hrs/{hr}', [\App\Http\Controllers\FollowUp\PortalController::class, 'destroy'])->name('hrs.destroy');
    });
});

Route::prefix('admin')->group(function () {

    Route::get('/login', [AuthController::class, 'login'])->name('admin.login');
    Route::post('/login', [AuthController::class, 'loginSubmit'])->name('admin.login.submit');

    Route::middleware('admin.auth')->name('admin.')->group(function () {

        Route::get('/follow-up/admins/users', [\App\Http\Controllers\Admin\FollowUpController::class, 'searchUsers'])->name('follow-up.admins.users');
        Route::get('/follow-up/admins', [\App\Http\Controllers\Admin\FollowUpController::class, 'admins'])->name('follow-up.admins.index');
        Route::post('/follow-up/admins', [\App\Http\Controllers\Admin\FollowUpController::class, 'storeAdmin'])->name('follow-up.admins.store');
        Route::get('/follow-up/admins/{admin}', [\App\Http\Controllers\Admin\FollowUpController::class, 'showAdmin'])->name('follow-up.admins.show');
        Route::put('/follow-up/admins/{admin}', [\App\Http\Controllers\Admin\FollowUpController::class, 'updateAdmin'])->name('follow-up.admins.update');
        Route::delete('/follow-up/admins/{admin}', [\App\Http\Controllers\Admin\FollowUpController::class, 'destroyAdmin'])->name('follow-up.admins.destroy');
        Route::post('/follow-up/admins/{admin}/enter', [\App\Http\Controllers\Admin\FollowUpController::class, 'enterAdmin'])->name('follow-up.admins.enter');
        Route::get('/follow-up/files', [\App\Http\Controllers\Admin\FollowUpController::class, 'files'])->name('follow-up.files.index');
        Route::post('/follow-up/files', [\App\Http\Controllers\Admin\FollowUpController::class, 'storeFile'])->name('follow-up.files.store');
        Route::get('/follow-up/files/{file}/view', [\App\Http\Controllers\Admin\FollowUpController::class, 'viewFile'])->name('follow-up.files.view');
        Route::delete('/follow-up/files/{file}', [\App\Http\Controllers\Admin\FollowUpController::class, 'destroyFile'])->name('follow-up.files.destroy');
        Route::get('/follow-up/passcode', [\App\Http\Controllers\Admin\FollowUpController::class, 'passcode'])->name('follow-up.passcode.index');
        Route::put('/follow-up/passcode', [\App\Http\Controllers\Admin\FollowUpController::class, 'savePasscode'])->name('follow-up.passcode.update');

        Route::put('/independent-alarm/{alarm}', [\App\Http\Controllers\Admin\IndependentAlarmController::class, 'update'])->name('independent-alarm.edit');
        Route::delete('/independent-alarm/{alarm}', [\App\Http\Controllers\Admin\IndependentAlarmController::class, 'destroy'])->name('independent-alarm.destroy');
        Route::get('/content-categories', [\App\Http\Controllers\Admin\ContentCategoryController::class, 'index'])->name('content-categories.index');
        Route::post('/content-categories', [\App\Http\Controllers\Admin\ContentCategoryController::class, 'store'])->name('content-categories.store');
        Route::put('/content-categories/{contentCategory}', [\App\Http\Controllers\Admin\ContentCategoryController::class, 'update'])->name('content-categories.update');
        Route::delete('/content-categories/{contentCategory}', [\App\Http\Controllers\Admin\ContentCategoryController::class, 'destroy'])->name('content-categories.destroy');
        Route::get('/announcement-notices', [\App\Http\Controllers\Admin\AnnouncementNoticeController::class, 'index'])->name('announcement-notices.index');
        Route::post('/announcement-notices', [\App\Http\Controllers\Admin\AnnouncementNoticeController::class, 'store'])->name('announcement-notices.store');
        Route::put('/announcement-notices/{notice}', [\App\Http\Controllers\Admin\AnnouncementNoticeController::class, 'update'])->name('announcement-notices.update');
        Route::delete('/announcement-notices/{notice}', [\App\Http\Controllers\Admin\AnnouncementNoticeController::class, 'destroy'])->name('announcement-notices.destroy');
        Route::get('/daily-levels/reports', [\App\Http\Controllers\Admin\QuizReportController::class, 'index'])->name('daily-levels.reports');

        Route::get('/independent-alarm', [\App\Http\Controllers\Admin\IndependentAlarmController::class, 'index'])->name('independent-alarm.index');
        Route::post('/independent-alarm', [\App\Http\Controllers\Admin\IndependentAlarmController::class, 'update'])->name('independent-alarm.update');
        Route::get('/daily-levels/import/template', [\App\Http\Controllers\Admin\DailyLevelImportController::class, 'template'])->name('daily-levels.import.template');
        Route::post('/daily-levels/import/preview', [\App\Http\Controllers\Admin\DailyLevelImportController::class, 'preview'])->name('daily-levels.import.preview');
        Route::post('/daily-levels/import/confirm', [\App\Http\Controllers\Admin\DailyLevelImportController::class, 'confirm'])->name('daily-levels.import.confirm');
        Route::get('/daily-levels', [\App\Http\Controllers\Admin\DailyLevelController::class, 'index'])->name('daily-levels.index');
        Route::get('/daily-levels/attempts', [\App\Http\Controllers\Admin\DailyLevelController::class, 'attempts'])->name('daily-levels.attempts');
        Route::get('/daily-levels/{dailyLevel}/edit', [\App\Http\Controllers\Admin\DailyLevelController::class, 'edit'])->name('daily-levels.edit');
        Route::put('/daily-levels/{dailyLevel}', [\App\Http\Controllers\Admin\DailyLevelController::class, 'update'])->name('daily-levels.update');
        Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
        Route::get('/lucky-draw/settings', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'settings'])->name('lucky-draw.settings');
        Route::post('/lucky-draw/settings', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'storeGame'])->name('lucky-draw.games.store');
        Route::get('/lucky-draw/settings/{game}', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'showGame'])->name('lucky-draw.games.show');
        Route::put('/lucky-draw/settings/{game}', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'updateGame'])->name('lucky-draw.games.update');
        Route::delete('/lucky-draw/settings/{game}', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'destroyGame'])->name('lucky-draw.games.destroy');
        Route::get('/lucky-draw/winners-history', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'winnersHistory'])->name('lucky-draw.winners-history');
        Route::get('/lucky-draw', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'index'])->name('lucky-draw.index');
        Route::post('/lucky-draw', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'store'])->name('lucky-draw.store');
        Route::get('/lucky-draw/{schedule}/participants', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'participants'])->name('lucky-draw.participants');
        Route::patch('/lucky-draw/{schedule}/participants/{participant}', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'reviewParticipant'])->name('lucky-draw.participants.review');
        Route::delete('/lucky-draw/{schedule}/participants/{participant}', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'destroyParticipant'])->name('lucky-draw.participants.destroy');
        Route::get('/lucky-draw/{schedule}/participants/{participant}/file', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'participantFile'])->name('lucky-draw.participants.file');
        Route::get('/lucky-draw/{schedule}', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'show'])->name('lucky-draw.show');
        Route::put('/lucky-draw/{schedule}', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'update'])->name('lucky-draw.update');
        Route::delete('/lucky-draw/{schedule}', [\App\Http\Controllers\Admin\LuckyDrawController::class, 'destroy'])->name('lucky-draw.destroy');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
        Route::get('/edit_profile', [AuthController::class, 'edit_profile'])->name('edit_profile');
        Route::put('/profile/update', [AuthController::class, 'profile_update'])->name('profile.update');
        
        Route::get('/notifications/read/{id}', [AuthController::class, 'markAsRead'])->name('notification.read');
        Route::get('/notification-data', [AuthController::class, 'notificationData'])->name('notification.data');

         Route::get('/list-admin-users', [AdminUserController::class, 'index'])->name('admin-users.index');
        Route::get('/add-admin-user', [AdminUserController::class, 'create'])->name('admin-users.create');
        Route::post('/add-admin-user', [AdminUserController::class, 'store'])->name('admin-users.store');
        Route::get('/edit-admin-user/{id}', [AdminUserController::class, 'edit'])->name('admin-users.edit');
        Route::put('/edit-admin-user/{id}', [AdminUserController::class, 'update'])->name('admin-users.update');
        Route::delete('/delete-admin-user/{id}', [AdminUserController::class, 'destroy'])->name('admin-users.destroy');
        
         Route::get('/enquiry-list', [AdminUserController::class, 'enquiry_list'])->name('enquiry.list');
        Route::delete('/delete-enquiry-list/{id}', [AdminUserController::class, 'enquiry_destroy'])->name('enquiry.list.destroy');

        Route::get('/manage-roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/manage-roles', [RoleController::class, 'store'])->name('roles.store');
        Route::delete('/manage-roles/{id}', [RoleController::class, 'destroy'])->name('roles.destroy');
        Route::get('/manage-roles/edit/{id}', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/manage-roles/update/{id}', [RoleController::class, 'update'])->name('roles.update');
        Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.permissions.update');
        
        Route::resource('types', TypeController::class)->except(['show']);        
        Route::resource('work-videos', AdminWorkVideosController::class)->except(['show']);
        
        // Mux Videos
        Route::resource('mux-videos', MuxVideoController::class);
        Route::put('mux-videos/{mux_video}/display-position', [MuxVideoController::class, 'updateDisplayPosition'])->name('mux-videos.display-position');
        Route::post('mux-videos/{mux_video}/upload-complete', [MuxVideoController::class, 'uploadComplete'])->name('mux-videos.upload-complete');
        Route::get('mux-videos/{mux_video}/check-status', [MuxVideoController::class, 'checkStatus'])->name('mux-videos.check-status');
        Route::post('mux-videos/{mux_video}/regenerate-token', [MuxVideoController::class, 'regenerateToken'])->name('mux-videos.regenerate-token');
        Route::post('mux-videos/bulk-regenerate', [MuxVideoController::class, 'bulkRegenerateTokens'])->name('mux-videos.bulk-regenerate');
        Route::get('mux-videos/{mux_video}/viewers', [MuxVideoController::class, 'viewers'])->name('mux-videos.viewers');
     
         Route::get('/list-users', [UserController::class, 'index'])->name('users.index');
        Route::get('/list-users/uplines', [UserController::class, 'searchUplines'])->name('users.uplines');
        Route::post('/list-users/bulk-password', [UserController::class, 'updateAllPasswords'])->name('users.bulk-password');
        Route::get('/add-user', [UserController::class, 'create'])->name('users.create');
        Route::post('/add-user', [UserController::class, 'store'])->name('users.store');
        Route::get('/edit-user/{id}', [UserController::class, 'edit'])->name('users.edit');
        Route::post('/edit-user/{id}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/delete-user/{id}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/users/export/csv', [UserController::class, 'exportCsv'])->name('users.export.csv');
        Route::get('/users/import', [UserController::class, 'importPage'])->name('users.import.page');
        Route::post('/users/import', [UserController::class, 'import'])->name('users.import');
        Route::get('/users/template', [UserController::class, 'downloadTemplate'])->name('users.template');
        Route::get('/recruitment-app', [\App\Http\Controllers\Admin\RecruitmentAppController::class, 'index'])->name('recruitment-app.index');
        Route::get('/recruitment-app/{visitor}', [\App\Http\Controllers\Admin\RecruitmentAppController::class, 'show'])->whereNumber('visitor')->name('recruitment-app.show');
        Route::get('/registration-app', [RegistrationAppController::class, 'index'])->name('registration-app.index');
        Route::post('/registration-app/share-links', [\App\Http\Controllers\Admin\RegistrationShareController::class, 'store'])->name('registration-app.share-links.store');
        Route::delete('/registration-app/share-links/{shareLink}', [\App\Http\Controllers\Admin\RegistrationShareController::class, 'destroy'])->name('registration-app.share-links.destroy');
        Route::get('/registration-app/data', [RegistrationAppController::class, 'data'])->name('registration-app.data');
        Route::post('/registration-app/video/activate', [\App\Http\Controllers\Admin\RegistrationVideoController::class, 'activate'])->name('registration-app.video.activate');
        Route::delete('/registration-app/video/{video}', [\App\Http\Controllers\Admin\RegistrationVideoController::class, 'destroy'])->name('registration-app.video.destroy');
        Route::get('/registration-app/create', [RegistrationAppController::class, 'create'])->name('registration-app.create');
        Route::post('/registration-app', [RegistrationAppController::class, 'store'])->name('registration-app.store');
        Route::post('/registration-app/{registrationApplication}/whatsapp-share', [RegistrationAppController::class, 'markWhatsappShared'])->name('registration-app.whatsapp-share');
        Route::delete('/registration-app/{registrationApplication}', [RegistrationAppController::class, 'destroy'])->name('registration-app.destroy');
        Route::get('/registration-app/states/{state}/districts', [RegistrationAppController::class, 'districts'])->name('registration-app.districts');
        Route::get('/registration-app/export', [RegistrationAppController::class, 'export'])->name('registration-app.export');
        Route::post('/registration-app/selected-export', [RegistrationAppController::class, 'selectedExport'])->name('registration-app.selected-export');
        Route::get('/get-uplines/{director_id}', [UserController::class, 'getUplines']);
        Route::get('/upline-details/{id}', [UserController::class, 'getUplineDetails']);
        
         Route::get('/list-cms', [CMSController::class, 'index'])->name('cms.index');
        Route::get('/add-cms', [CMSController::class, 'create'])->name('cms.create');
        Route::post('/add-cms', [CMSController::class, 'store'])->name('cms.store');
        Route::get('/edit-cms/{id}', [CMSController::class, 'edit'])->name('cms.edit');
        Route::post('/edit-cms/{id}', [CMSController::class, 'update'])->name('cms.update');
        Route::delete('/delete-cms/{id}', [CMSController::class, 'destroy'])->name('cms.destroy');
        Route::get('/social-media-settings', [CMSController::class, 'socialMediaSettings'])->name('cms.social-media');
        Route::post('/social-media-settings', [CMSController::class, 'saveSocialMediaSettings'])->name('cms.social-media.save');

         Route::get('/list-faq', [FAQController::class, 'index'])->name('faq.index');
        Route::get('/add-faq', [FAQController::class, 'create'])->name('faq.create');
        Route::post('/add-faq', [FAQController::class, 'store'])->name('faq.store');
        Route::get('/edit-faq/{id}', [FAQController::class, 'edit'])->name('faq.edit');
        Route::post('/edit-faq/{id}', [FAQController::class, 'update'])->name('faq.update');
        Route::delete('/delete-faq/{id}', [FAQController::class, 'destroy'])->name('faq.destroy');

         Route::get('/list-testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');
        Route::get('/add-testimonials', [TestimonialController::class, 'create'])->name('testimonials.create');
        Route::post('/add-testimonials', [TestimonialController::class, 'store'])->name('testimonials.store');
        Route::get('/edit-testimonials/{id}', [TestimonialController::class, 'edit'])->name('testimonials.edit');
        Route::post('/edit-testimonials/{id}', [TestimonialController::class, 'update'])->name('testimonials.update');
        Route::delete('/delete-testimonials/{id}', [TestimonialController::class, 'destroy'])->name('testimonials.destroy');

        Route::get('/site-settings', [SiteSettingController::class, 'create'])->name('site-settings.create');
        Route::post('/site-settings/store', [SiteSettingController::class, 'store'])->name('site-settings.store');

        Route::get('/banner-settings', [BannerSettingController::class, 'create'])->name('banner-settings.create');
        Route::post('/banner-settings/store', [BannerSettingController::class, 'store'])->name('banner-settings.store');

        Route::get('/banners', [BannerController::class, 'index'])->name('banners.index');
        Route::get('/banners/create', [BannerController::class, 'create'])->name('banners.create');
        Route::get('/banners/template-options', [BannerController::class, 'templateOptions'])->name('banners.template-options');
        Route::put('/banners/categories/{category}/visibility', [\App\Http\Controllers\Admin\BannerCategorySettingsController::class, 'update'])->name('banners.category-visibility');
        Route::post('/banners/categories/{category}/template', [\App\Http\Controllers\Admin\BannerCategorySettingsController::class, 'template'])->name('banners.new-template');
        Route::get('/banners/template-settings', [BannerTemplateSettingController::class, 'showForm'])->name('banners.template-settings');
        Route::post('/banners/template-option-names', [\App\Http\Controllers\Admin\BannerOptionNameController::class, 'update'])->name('banners.option-names.update');
        Route::post('/banners/template-settings', [BannerTemplateSettingController::class, 'save'])->name('banners.template-settings.save');
        Route::get('/banners/template-settings/preview', [BannerTemplateSettingController::class, 'preview'])->name('banners.template-settings.preview');
        Route::post('/banners', [BannerController::class, 'store'])->name('banners.store');
        Route::post('/banners/bulk-delete', [BannerController::class, 'bulkDelete'])->name('banners.bulk-delete');
        Route::get('/banners/{banner}', [BannerController::class, 'show'])->name('banners.show');
        Route::get('/banners/{banner}/download', [BannerController::class, 'download'])->name('banners.download');
        Route::patch('/banners/{banner}/status', [BannerController::class, 'updateStatus'])->name('banners.status');
        Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');

        // Flash News
        Route::get('/flash-news', [FlashNewsController::class, 'index'])->name('flash-news.index');
        Route::post('/flash-news', [FlashNewsController::class, 'save'])->name('flash-news.save');

        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::patch('/announcements/{announcement}/status', [AnnouncementController::class, 'updateStatus'])->name('announcements.status');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

        Route::get('/about-page', [CMSController::class, 'about'])->name('about.edit');
        Route::post('/about-page', [CMSController::class, 'about_update'])->name('about.update');

         Route::get('/list-country', [LocationController::class, 'index'])->name('country.index');
        Route::get('/add-country', [LocationController::class, 'create'])->name('country.create');
        Route::post('/add-country', [LocationController::class, 'store'])->name('country.store');
        Route::get('/edit-country/{id}', [LocationController::class, 'edit'])->name('country.edit');
        Route::post('/edit-country/{id}', [LocationController::class, 'update'])->name('country.update');
        Route::delete('/delete-country/{id}', [LocationController::class, 'destroy'])->name('country.destroy');

        Route::get('/list-states', [LocationController::class, 'states'])->name('states.index');
        Route::get('/add-states', [LocationController::class, 'state_create'])->name('states.create');
        Route::post('/add-states', [LocationController::class, 'state_store'])->name('states.store');
        Route::get('/edit-states/{id}', [LocationController::class, 'state_edit'])->name('states.edit');
        Route::post('/edit-states/{id}', [LocationController::class, 'state_update'])->name('states.update');
        Route::delete('/delete-states/{id}', [LocationController::class, 'state_destroy'])->name('states.destroy');

        Route::get('/list-city', [LocationController::class, 'city'])->name('city.index');
        Route::get('/add-city', [LocationController::class, 'city_create'])->name('city.create');
        Route::post('/add-city', [LocationController::class, 'city_store'])->name('city.store');
        Route::get('/edit-city/{id}', [LocationController::class, 'city_edit'])->name('city.edit');
        Route::post('/edit-city/{id}', [LocationController::class, 'city_update'])->name('city.update');
        Route::delete('/delete-city/{id}', [LocationController::class, 'city_destroy'])->name('city.destroy');

        Route::get('/get-states/{country_id}', [LocationController::class, 'getStates'])->name('get-states');
        Route::get('/get-cities/{state_id}', [LocationController::class, 'getCities']);
        Route::get('/get-directors-by-star-above/{starAboveId}', [UserController::class, 'getDirectorsByStarAbove']);
        
        Route::get('/general-settings', [GeneralSettingController::class, 'index'])->name('settings.general');
        Route::post('/general-settings', [GeneralSettingController::class, 'update'])->name('settings.general.update');
        Route::resource('levels', LevelController::class);
        Route::resource('lines', LineController::class);
        Route::resource('uplines', UpLineController::class);

        Route::get('/session-settings', [SessionSettingController::class, 'index'])->name('session.settings');
        Route::post('/session-settings', [SessionSettingController::class, 'update'])->name('session.settings.update');

        Route::resource('content', ContentManagementController::class);
        
        Route::get('/content/preview/{id}', [ContentManagementController::class, 'preview'])->name('content.preview');
        Route::get('/content/{id}/viewers', [ContentManagementController::class, 'viewers'])->name('content.viewers');
        Route::get('sessions', [SessionScheduleController::class, 'index'])->name('sessions.index');
        Route::get('sessions/create', [SessionScheduleController::class, 'create'])->name('sessions.create');
        Route::post('sessions/store', [SessionScheduleController::class, 'store'])->name('sessions.store');
        Route::get('sessions/prime-meeting', [SessionScheduleController::class, 'primeMeeting'])->name('sessions.prime-meeting');
        Route::get('sessions/prime-meeting/attendance', [SessionScheduleController::class, 'primeMeetingAttendance'])->name('sessions.prime-meeting.attendance');
        Route::post('sessions/prime-meeting', [SessionScheduleController::class, 'savePrimeMeeting'])->name('sessions.prime-meeting.save');
        Route::patch('sessions/prime-meeting/status', [SessionScheduleController::class, 'updateGeneralPrimeMeetingStatus'])->name('sessions.prime-meeting.status');
        Route::patch('sessions/call-visibility/{module}', [SessionScheduleController::class, 'updateCallVisibility'])->name('sessions.call-visibility');
        Route::get('sessions/morning-meeting-links', [SessionScheduleController::class, 'morningMeetingLinks'])->name('sessions.morning-meeting-links');
        Route::get('sessions/morning-meeting-links/data', [SessionScheduleController::class, 'morningMeetingLinksData'])->name('sessions.morning-meeting-links.data');
        Route::patch('sessions/morning-meeting-links/{morningMeeting}/status', [SessionScheduleController::class, 'updateMorningMeetingStatus'])->name('sessions.morning-meeting-links.status');
        
        // Prime Meeting User-Specific CRUD
        Route::patch('sessions/prime-meetings/{id}/status', [PrimeMeetingController::class, 'updateStatus'])->name('sessions.prime-meetings.status');
        Route::resource('sessions/prime-meetings', PrimeMeetingController::class)->names('sessions.prime-meetings');
        
        Route::get('sessions/{id}/urls', [SessionScheduleController::class, 'urls'])->name('sessions.urls');
        Route::get('sessions/{id}/edit', [SessionScheduleController::class, 'edit'])->name('sessions.edit');
        Route::post('sessions/{id}', [SessionScheduleController::class, 'update'])->name('sessions.update');
        Route::delete('sessions/{id}', [SessionScheduleController::class, 'destroy'])->name('sessions.destroy');
        Route::get('discussion-sessions', [SessionScheduleController::class, 'index'])->defaults('sessionType', 'discussion')->name('discussion-sessions.index');
        Route::get('discussion-sessions/create', [SessionScheduleController::class, 'create'])->defaults('sessionType', 'discussion')->name('discussion-sessions.create');
        Route::post('discussion-sessions/store', [SessionScheduleController::class, 'store'])->defaults('sessionType', 'discussion')->name('discussion-sessions.store');
        Route::get('discussion-sessions/{id}/urls', [SessionScheduleController::class, 'urls'])->defaults('sessionType', 'discussion')->name('discussion-sessions.urls');
        Route::get('discussion-sessions/{id}/edit', [SessionScheduleController::class, 'edit'])->defaults('sessionType', 'discussion')->name('discussion-sessions.edit');
        Route::post('discussion-sessions/{id}', [SessionScheduleController::class, 'update'])->defaults('sessionType', 'discussion')->name('discussion-sessions.update');
        Route::delete('discussion-sessions/{id}', [SessionScheduleController::class, 'destroy'])->defaults('sessionType', 'discussion')->name('discussion-sessions.destroy');

        Route::get('/zoom-settings', [ZoomSettingController::class, 'index'])->name('zoom.settings');
        Route::post('/zoom-settings', [ZoomSettingController::class, 'store'])->name('zoom.settings.store');

         Route::get('/notifications/send', [NotificationController::class, 'create'])->name('notifications.create');
        Route::post('/notifications/send', [NotificationController::class, 'store'])->name('notifications.store');

        Route::get('/notifications/logs', [NotificationController::class, 'index'])->name('notifications.logs');

        
         Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
         Route::get('/attendance/create', [AttendanceController::class, 'create'])->name('attendance.create');
        Route::post('/attendance/load-users', [AttendanceController::class, 'loadUsers'])->name('attendance.load');
        Route::post('/attendance/store', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::post('/attendance/sync', [AttendanceController::class, 'sync'])->name('attendance.sync');
        Route::get('/attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');

        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::get('/team/create', [TeamController::class, 'create'])->name('team.create');
        Route::post('/team/store', [TeamController::class, 'store'])->name('team.store');
        Route::get('/team/members/{id}', [TeamController::class, 'members'])->name('team.members');
        Route::get('/team/edit/{id}', [TeamController::class, 'edit'])->name('team.edit');
        Route::post('/team/update/{id}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('/team/delete/{id}', [TeamController::class, 'delete'])->name('team.destroy');

        Route::get('/team/{id}/members/export', [TeamController::class, 'exportMembers'])->name('team.members.export');
        Route::get('/team/{id}/add-member', [TeamController::class, 'addMember'])->name('team.addMember');
        Route::post('/team/store-member', [TeamController::class, 'storeMember'])->name('team.storeMember');
        
        Route::get('/team-tracking', [TeamController::class, 'team_tracking'])->name('team.tracking');
        Route::get('/team-tracking/export', [TeamController::class, 'exportPdf'])->name('team.tracking.export');
        
        Route::get('/danger-zone/report', [ReportController::class, 'dangerZoneView'])->name('danger_zone.report');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/create', [ReportController::class, 'create'])->name('reports.create');
        Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
        Route::get('/reports/{id}/user-files', [ReportController::class, 'userFiles'])->name('reports.user-files');
        Route::get('/reports/{id}/edit', [ReportController::class, 'edit'])->name('reports.edit');
        Route::post('/reports/{id}', [ReportController::class, 'update'])->name('reports.update');
        Route::delete('/reports/{id}', [ReportController::class, 'destroy'])->name('reports.destroy');

        Route::get('/supplements-alarm', [SupplementsAlarmController::class, 'index'])->name('supplements-alarms.index');
        Route::get('/supplements-alarm/create', [SupplementsAlarmController::class, 'create'])->name('supplements-alarms.create');
        Route::post('/supplements-alarm', [SupplementsAlarmController::class, 'store'])->name('supplements-alarms.store');
        Route::get('/supplements-alarm/{id}/edit', [SupplementsAlarmController::class, 'edit'])->name('supplements-alarms.edit');
        Route::post('/supplements-alarm/{id}', [SupplementsAlarmController::class, 'update'])->name('supplements-alarms.update');
        Route::delete('/supplements-alarm/{id}', [SupplementsAlarmController::class, 'destroy'])->name('supplements-alarms.destroy');

        Route::get('/photo-display', [DisplayController::class, 'index'])
            ->defaults('display_type', 'display_1')
            ->name('display.index');
        Route::get('/photo-display/create', [DisplayController::class, 'create'])
            ->defaults('display_type', 'display_1')
            ->name('display.create');
        Route::post('/photo-display', [DisplayController::class, 'store'])
            ->defaults('display_type', 'display_1')
            ->name('display.store');
        Route::get('/photo-display/{id}/edit', [DisplayController::class, 'edit'])
            ->defaults('display_type', 'display_1')
            ->name('display.edit');
        Route::post('/photo-display/{id}', [DisplayController::class, 'update'])
            ->defaults('display_type', 'display_1')
            ->name('display.update');
        Route::delete('/photo-display/{id}', [DisplayController::class, 'destroy'])
            ->defaults('display_type', 'display_1')
            ->name('display.destroy');

        Route::get('/photo-display-2', [DisplayController::class, 'index'])
            ->defaults('display_type', 'display_2')
            ->name('display2.index');
        Route::get('/photo-display-2/create', [DisplayController::class, 'create'])
            ->defaults('display_type', 'display_2')
            ->name('display2.create');
        Route::post('/photo-display-2', [DisplayController::class, 'store'])
            ->defaults('display_type', 'display_2')
            ->name('display2.store');
        Route::get('/photo-display-2/{id}/edit', [DisplayController::class, 'edit'])
            ->defaults('display_type', 'display_2')
            ->name('display2.edit');
        Route::post('/photo-display-2/{id}', [DisplayController::class, 'update'])
            ->defaults('display_type', 'display_2')
            ->name('display2.update');
        Route::delete('/photo-display-2/{id}', [DisplayController::class, 'destroy'])
            ->defaults('display_type', 'display_2')
            ->name('display2.destroy');

        // Catalog Gallery Routes
        Route::get('/catalog-gallery', [CatalogGalleryController::class, 'index'])
            ->name('catalog-gallery.index');
        Route::get('/catalog-gallery/create', [CatalogGalleryController::class, 'create'])
            ->name('catalog-gallery.create');
        Route::post('/catalog-gallery', [CatalogGalleryController::class, 'store'])
            ->name('catalog-gallery.store');
        Route::get('/catalog-gallery/{id}/edit', [CatalogGalleryController::class, 'edit'])
            ->name('catalog-gallery.edit');
        Route::post('/catalog-gallery/{id}', [CatalogGalleryController::class, 'update'])
            ->name('catalog-gallery.update');
        Route::delete('/catalog-gallery/{id}', [CatalogGalleryController::class, 'destroy'])
            ->name('catalog-gallery.destroy');

        Route::get('/day-reminders', [\App\Http\Controllers\Admin\DayReminderController::class, 'index'])
            ->name('day-reminders.index');
        Route::post('/day-reminders', [\App\Http\Controllers\Admin\DayReminderController::class, 'store'])
            ->name('day-reminders.store');


    });
});

Route::get('system/migrate/{filename}', function ($filename) {
    Artisan::call('migrate', [
        '--path' => 'database/migrations/'.$filename.'.php',
        '--force' => true,
    ]);

    return '<pre>'.Artisan::output().'</pre>';
});

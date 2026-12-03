<?php
// Cache buster: 2026-07-06 14:30:00 - Force OPcache recompilation
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Team;
use App\Models\Content;
use App\Models\Designation;
use App\Models\Role;
use App\Models\UpLine;
use App\Models\Level;
use App\Models\SkillLevel;
use App\Models\Line;
use App\Models\TeamMember;
use App\Models\PhotoDisplay;
use App\Models\CatalogGallery;
use App\Models\ContentPlayLog;
use App\Models\DailyLevelAttempt;
use App\Models\SessionTitle;
use App\Models\SupplementAlarm;
use App\Models\MorningMeeting;
use App\Models\GeneratedReport;
use App\Models\GeneratedReportUserFile;
use App\Models\SessionSchedule;
use App\Models\SessionSetting;
use App\Models\SessionZoomRegistrant;
use App\Models\GeneralSetting;
use App\Models\Notification;
use App\Models\SocialMediaSetting;
use App\Models\Attendance;
use App\Models\SessionAttendanceLog;
use App\Models\SessionAttendanceCheckpoint;
use App\Models\PrimeMeeting;
use App\Services\ZoomSessionService;
use App\Services\NewUserNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Carbon\Carbon;
use RuntimeException;

class AuthController extends Controller
{

    public function signup(Request $request)
    {
        $request->validate(['device_id' => 'nullable|string|max:191', 'device_name' => 'nullable|string|max:191', 'device_platform' => 'nullable|in:android,ios']);
        if ($request->filled('star_level_id') && !$request->filled('star_above_director_id')) {
            $request->merge([
                'star_above_director_id' => $request->input('star_level_id'),
            ]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'distributor_id' => 'required|unique:users,distributor_id',
            'phone' => 'required|unique:users,phone',
            'email' => 'nullable|email|max:255',
            'whatsapp_number' => 'nullable',
            'skill_level_id' => 'nullable|exists:skill_levels,id',
            'star_above_director_id' => 'nullable|exists:users,id',
            'director_id' => 'nullable|exists:users,id',
            'star_id' => 'nullable|exists:roles,id',
            'level_id' => 'nullable|exists:roles,id',
            'upline_id' => 'nullable|exists:users,id',
            'line' => 'nullable|exists:lines,id',
            'password' => 'required|min:6',
            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'sponsor_id' => 'nullable|exists:users,id',
        ]);

        $starAboveDirectorId = $validated['star_above_director_id'] ?? null;

        // $upline = User::where('distributor_id', $request->upline_id)->first();

        // if (!$upline) {
        //     return response()->json([
        //         'status' => false,
        //         'message' => 'Invalid upline ID'
        //     ], 404);
        // }

        // $positionExists = User::where('upline_id', $upline->id)
        //     ->where('line', $request->line)
        //     ->exists();

        // if ($positionExists) {
        //     return response()->json([
        //         'status' => false,
        //         'message' => 'This position is already filled under selected upline'
        //     ], 400);
        // }

        $user = new User();
        $user->name = $request->name;
        $user->distributor_id = $request->distributor_id;
        $user->phone = $request->phone;
        $user->email = $request->email;
        $user->whatsapp_no = $request->whatsapp_number ?? $request->phone;
        $user->skill_level_id = $request->skill_level_id;
        $user->star_level_id = $starAboveDirectorId;
        $user->director_id = $request->director_id;
        $user->sponsor_id = $request->sponsor_id;
        $user->role = $request->star_id;
        $user->level_id = $request->level_id;
        $user->upline_id = $request->upline_id;
        $user->line_id = $request->line;
        $user->password = Hash::make($request->password);
        $user->show_password = $request->password;

        $profileImage = null;

        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/profile'), $filename);
            $profileImage = 'uploads/profile/' . $filename;
            $user->profile_image = $profileImage;
        }

        $user->save();
        $token = $this->issueApiToken($user);

        app(NewUserNotificationService::class)->notify($user);


        return response()->json([
            'status' => true,
            'message' => 'Signup successful',
            'token' => $token,
            'data' => [
                'name' => $user->name,
                'distributor_id' => $user->distributor_id,
                'phone' => $user->phone,
                'star_above_director_id' => $user->star_level_id,
                'role' => $user->role ?? 'user',
            ]
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'distributor_id' => 'required',
            'password' => 'required',
            'device_id' => 'nullable|string|max:191', 'device_name' => 'nullable|string|max:191', 'device_platform' => 'nullable|in:android,ios'
        ]);

        $user = User::where('distributor_id', $request->distributor_id)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Distributor not found'
            ], 404);
        }

        if (!in_array((string) $user->status, ['Active', 'active'], true)) {
            return response()->json([
                'status' => false,
                'message' => 'Your account is inactive. Please contact admin.'
            ], 403);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid password'
            ], 401);
        }

        $token = $this->issueApiToken($user);

        return response()->json([
            'status' => true,
            'message' => 'Login successful',
            'token'  => $token,
            // 'data' => [
            //     'name' => $user->name,
            //     'distributor_id' => $user->distributor_id,
            //     'phone' => $user->phone,
            //     'whatsapp_no' =>$user->whatsapp_no,
            //     'role' => $user->roles->name,
            //     'level' => $user->level->name,
            //     'line' =>$user->line->line_name,
            // ]
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $this->revokeCurrentApiToken($request, $user);

        return response()->json([
            'status' => true,
            'message' => 'Logout successful',
        ]);
    }

    public function statusOverview()
    {
        $timezone = 'Asia/Kolkata';
        $now = Carbon::now($timezone);
        $totalUsers = User::query()
            ->where('status', 'Active')
            ->count();

        $periods = [
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'weekly' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'monthly' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        ];

        $overview = [];

        // Each general Prime Meeting has four configured checkpoints. A user's
        // occurrence is worth its highest completed percentage (25/50/75/100),
        // rather than the old Full/Half Zoom attendance row.
        $primeMeetingCount = Schema::hasTable('prime_meetings')
            ? PrimeMeeting::query()->where('is_general', true)->where('status', true)->count()
            : 0;

        foreach ($periods as $label => [$startDate, $endDate]) {
            $through = $endDate->copy()->min($now->copy()->endOfDay());
            $occurrences = Schema::hasTable('session_attendance_checkpoints') && $primeMeetingCount > 0
                ? SessionAttendanceCheckpoint::query()
                    ->whereBetween('occurrence_date', [$startDate->toDateString(), $through->toDateString()])
                    ->select('user_id', 'prime_meeting_id', 'occurrence_date', DB::raw('MAX(percentage) as percentage'))
                    ->groupBy('user_id', 'prime_meeting_id', 'occurrence_date')
                    ->get()
                : collect();

            $fullCount = $occurrences->where('percentage', 100)->count();
            // Preserve the legacy output field: it now represents every
            // partially completed occurrence (25%, 50%, or 75%).
            $halfCount = $occurrences->filter(fn ($row) => (int) $row->percentage > 0 && (int) $row->percentage < 100)->count();
            $attendedUsers = $occurrences->pluck('user_id')->unique()->count();
            $elapsedDays = max(1, $startDate->copy()->startOfDay()->diffInDays($through->copy()->startOfDay()) + 1);
            $possiblePercentage = $totalUsers * $primeMeetingCount * $elapsedDays * 100;

            $overview[$label] = [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'total_users' => $totalUsers,
                'attended_users' => $attendedUsers,
                'full_count' => $fullCount,
                'half_count' => $halfCount,
                'attendance_percentage' => $possiblePercentage > 0
                    ? round(($occurrences->sum('percentage') / $possiblePercentage) * 100, 2)
                    : 0,
            ];
        }

        return response()->json([
            'status' => true,
            'server_time' => $now->toDateTimeString(),
            'current_date' => $now->format('d M Y'),
            'overview' => $overview,
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        $user->load('emoji', 'skillLevel', 'level');
        $starAboveDirectorName = $user->starAbove->name ?? null;

        return response()->json([
            'status' => true,
            'message' => 'User profile fetched successfully',
            'data' => [
                'name' => $user->name,
                'distributor_id' => $user->distributor_id,
                'phone' => $user->phone,
                'email' => $user->email,
                'whatsapp_no' => $user->whatsapp_no,
                'star_above_director_name' => $starAboveDirectorName,
                'star' => $user->roles->name ?? null,
                'level' => $user->level->name ?? null,
                'skill_level' => $user->skillLevel->name ?? null,
                'director_id' => $user->director->id ?? null,
                'director' => $user->director->name ?? null,
                'upline_name' => $user->upline->name ?? null,
                'upline_id' => $user->upline->distributor_id ?? null,
                'line' => $user->line->line_name ?? null,
                'profile_image'   => $user->profile_image
                    ? asset($user->profile_image)
                    : null,
                'password' => $user->show_password,
                'jump_in'  => $user->jump_in,
                'emoji_id' => $user->emoji_id,
                'emoji' => $user->emoji?->emoji,
            ]
        ]);
    }

    public function edit_profile(Request $request)
    {
        $user = $request->user();
        $user->load('emoji');

        return response()->json([
            'status' => true,
            'message' => 'User profile fetched successfully',
            'data' => [
                'name' => $user->name,
                'distributor_id' => $user->distributor_id,
                'phone' => $user->phone,
                'email' => $user->email,
                'whatsapp_no' => $user->whatsapp_no,
                'star' => $user->role ?? null,
                'level' => $user->level_id ?? null,
                'director' => $user->director_id ?? null,
                'upline_name' => $user->upline->name ?? null,
                'upline_id' => $user->upline_id ?? null,
                'line' => $user->line_id ?? null,
                'profile_image'   => $user->profile_image
                    ? asset($user->profile_image)
                    : null,
                'password' => $user->show_password,
                'jump_in'  => $user->jump_in,
                'emoji_id' => $user->emoji_id,
                'emoji' => $user->emoji?->emoji,
            ]
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $whatsAppNumber = $request->input('whatsapp_no', $request->input('whatsapp_number'));

        $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|digits:10|unique:users,phone,' . $user->id,
            'whatsapp_number' => 'nullable|digits:10',
            'whatsapp_no' => 'nullable|digits:10',
            'password' => 'nullable|min:6',
            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'emoji_id' => 'nullable|integer|exists:emojis,id',
        ]);

        if ($request->filled('name')) {
            $user->name = $request->name;
        }

        if ($request->filled('phone')) {
            $user->phone = $request->phone;
        }

        if (!is_null($whatsAppNumber) && $whatsAppNumber !== '') {
            $user->whatsapp_no = $whatsAppNumber;
        }

        if ($request->filled('password')) {
            $user->password = bcrypt($request->password);
            $user->show_password = $request->password;
        }

        if ($request->has('emoji_id')) {
            $user->emoji_id = $request->emoji_id;
        }

        if ($request->hasFile('profile_image')) {

            if ($user->profile_image && file_exists(public_path($user->profile_image))) {
                unlink(public_path($user->profile_image));
            }
            $file = $request->file('profile_image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/profile'), $filename);
            $user->profile_image = 'uploads/profile/' . $filename;
        }

        $user->save();
        $user->load('emoji');

        return response()->json([
            'status' => true,
            'message' => 'Profile updated successfully',
            'data' => [
                'name' => $user->name,
                'phone' => $user->phone,
                'whatsapp_no' => $user->whatsapp_no,
                'profile_image' => $user->profile_image ? asset($user->profile_image) : null,
                'emoji_id' => $user->emoji_id,
                'emoji' => $user->emoji?->emoji,
            ]
        ]);
    }

    public function team(Request $request)
    {
        $user = $request->user();
        $query = app(\App\Services\DownlineSkillCountService::class)->directMembersQuery($user)
            ->with(['level', 'roles', 'line']);
        $members = $this->filterTeamList($query, $request)->orderBy('name')->get();

        return $this->teamListResponse($user, $members);
    }

    public function searchTeam(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'line' => 'nullable|string|max:100',
        ]);
        $user = $request->user();
        $query = app(\App\Services\DownlineSkillCountService::class)->membersQuery($user)
            ->with(['level', 'roles', 'line']);
        $members = $this->filterTeamList($query, $request)->orderBy('name')->get();

        return $this->teamListResponse($user, $members);
    }

    private function filterTeamList($query, Request $request)
    {
        return $query
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->query('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%'.$search.'%')
                        ->orWhere('distributor_id', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('mobile_no', 'like', '%'.$search.'%');
                });
            })
            ->when($request->filled('line'), function ($query) use ($request) {
                $line = (string) $request->line;
                $query->where(function ($q) use ($line) {
                    $q->where('line_id', $line)->orWhereHas('line', fn ($q) => $q->where('line_name', $line));
                });
            });
    }

    private function teamListResponse(User $user, $members)
    {
        // Use skill_level_id to determine edit permission
        // 1 = LM (Learning Mode) - no edit, 2 = TM (Teaching Mode) - no edit, 3 = DM (Duplication Mode) - can edit
        $skillLevelId = (int) ($user->skill_level_id ?? 0);
        $edit = true;  // Default: can edit
        
        if ($skillLevelId === 1 || $skillLevelId === 2) {
            // LM (1) and TM (2) cannot edit team members
            $edit = false;
        }

        $teamRows = $members->map(fn ($member) => [
            'id' => $member->id,
            'name' => $member->name,
            'level' => $member->level?->name,
            'line' => $member->line?->line_name,
            'line_id' => $member->line_id,
            'join_date' => $member->created_at->format('d-m-Y'),
            'access' => $member->roles?->access,
            'status' => $member->status,
            'edit' => $edit,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Team list fetched',
            'data' => $teamRows->values(),
        ]);
    }

    public function teamFilterByLine(Request $request, $line)
    {
        $request->merge(['line' => $line]);

        return $this->team($request);
    }

    public function teamMembers(Request $request, $id, ZoomSessionService $zoomSessionService)
    {
        $authUser = $request->user();
        // Keep the member-detail permission aligned with the /api/team listing.
        // LM (1) and TM (2) are view-only; other skill levels can edit.
        $edit = ! in_array((int) ($authUser->skill_level_id ?? 0), [1, 2], true);
        $team = Team::with(['owner', 'director'])->find($id);
        $teamUser = null;

        if (!$team) {
            // Check if requesting user is authorized to view this user's team
            $isAuthorized = false;
            
            // Direct checks
            if ($id == $authUser->id) {
                $isAuthorized = true; // Can view own team
            }
            
            $targetUser = User::find($id);
            if (!$targetUser) {
                return response()->json([
                    'status' => false,
                    'message' => 'Team not found',
                ], 404);
            }

            // Colleagues visible in the selected-director branch must also
            // be accessible through the existing member-detail endpoint.
            if (!$isAuthorized && app(\App\Services\DirectorBranchCountService::class)
                ->membersQuery($authUser)->whereKey($targetUser->id)->exists()) {
                $isAuthorized = true;
            }
            
            // Check if authUser is director or upline of targetUser
            if ($targetUser->director_id == $authUser->id || $targetUser->upline_id == $authUser->id) {
                $isAuthorized = true;
            }
            
            // Check if authUser is an upline in the chain (recursive check)
            if (!$isAuthorized && $targetUser->upline_id) {
                $currentUserId = $targetUser->upline_id;
                $visibleIds = app(\App\Services\DirectorBranchCountService::class)
                    ->membersQuery($authUser)->pluck('id')->map(fn ($id) => (int) $id)->all();
                $visited = [(int) $targetUser->id => true];
                while ($currentUserId && !isset($visited[(int) $currentUserId])) {
                    $visited[(int) $currentUserId] = true;
                    if ($currentUserId == $authUser->id || in_array((int) $currentUserId, $visibleIds, true)) {
                        $isAuthorized = true;
                        break;
                    }
                    $currentUser = User::find($currentUserId);
                    if (!$currentUser || !$currentUser->upline_id) {
                        break; // Reached top of chain
                    }
                    $currentUserId = $currentUser->upline_id;
                }
            }
            
            if (!$isAuthorized) {
                return response()->json([
                    'status' => false,
                    'message' => 'Team not found',
                ], 404);
            }
            
            $teamUser = $targetUser->load(['roles', 'upline']);
        }

        if ($team && (string) $team->team_director !== (string) $authUser->id && (string) $team->team_owner !== (string) $authUser->id) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        if ($team) {
            $members = TeamMember::with(['user.roles', 'user.level', 'user.line', 'referrer'])
                ->where('team_id', $team->id)
                ->whereDoesntHave('user.roles', function ($query) {
                    $this->applyExcludedRoleNameConditions($query);
                })
                ->when($request->filled('role'), function ($query) use ($request) {
                    $query->whereHas('user', function ($userQuery) use ($request) {
                        $userQuery->where('role', $request->role);
                    });
                })
                ->when($request->filled('status'), function ($query) use ($request) {
                    $query->where('status', $request->status);
                })
                ->orderByDesc('id')
                ->get();

            $memberUserIds = $members->pluck('user_id')->filter()->map(fn($userId) => (int) $userId)->values()->all();
        } else {
            $branchService = app(\App\Services\DirectorBranchCountService::class);
            // The first Get In opens the viewer's branch. Subsequent Get In
            // requests descend through the clicked member's own upline links;
            // recalculating their director branch repeats the same colleagues.
            $membersQuery = (int) $teamUser->id === (int) $authUser->id
                ? $branchService->membersQuery($authUser)
                : app(\App\Services\DownlineSkillCountService::class)->directMembersQuery($teamUser)
                    ->whereNotIn('id', [$teamUser->id, $authUser->id]);
            $membersQuery->with(['roles', 'level', 'line', 'upline', 'director']);
            $members = $membersQuery
                ->when($request->filled('role'), function ($query) use ($request) {
                    $query->where('role', $request->role);
                })
                ->when($request->filled('status'), function ($query) use ($request) {
                    $query->where('status', $request->status);
                })
                ->orderBy('name')
                ->get();

            $memberUserIds = $members->pluck('id')->filter()->map(fn($userId) => (int) $userId)->values()->all();
        }

        $attendanceMetrics = $this->lastSevenDaysAttendanceMetricsForUsers(
            $memberUserIds,
            $zoomSessionService
        );

        return response()->json([
            'status' => true,
            'message' => 'Team members fetched successfully',
            'team' => [
                'id' => $team?->id ?? $teamUser?->id,
                'team_code' => $team?->team_code,
                'team_title' => $team?->team_title ?? $teamUser?->name,
                'team_owner' => $team?->owner?->name ?? $authUser->name,
                'team_director' => $team?->director?->name ?? $teamUser?->name,
            ],
            'total' => $members->count(),
            'data' => $members->map(function ($member) use ($attendanceMetrics, $team, $edit) {
                if ($team) {
                    $metric = $attendanceMetrics[(int) $member->user_id] ?? $this->emptyAttendanceMetric();

                    return [
                        'id' => $member->id,
                        'user_id' => $member->user_id,
                        'name' => $member->user?->name,
                        'phone' => $member->user?->phone,
                        'color' => ucfirst((string) ($member->user?->user_color ?? 'none')),
                        'user_color' => $member->user?->user_color ?? 'none',
                        'referred_by' => $member->referrer?->name,
                        'position' => $member->user?->roles?->name,
                        'level' => $member->user?->level?->name,
                        'line' => $member->user?->line?->line_name,
                        'date_of_membership' => $member->created_at?->format('d-m-Y'),
                        'status' => $member->status,
                        'edit' => $edit,
                        'attendance_last_7_days' => $metric,
                        'attendance_percentage_last_7_days' => $metric['attendance_percentage'],
                    ];
                }

                $metric = $attendanceMetrics[(int) $member->id] ?? $this->emptyAttendanceMetric();

                return [
                    'id' => $member->id,
                    'user_id' => $member->id,
                    'name' => $member->name,
                    'phone' => $member->phone,
                    'color' => ucfirst((string) ($member->user_color ?? 'none')),
                    'user_color' => $member->user_color ?? 'none',
                    'referred_by' => $member->upline?->name,
                    'position' => $member->roles?->name,
                    'level' => $member->level?->name,
                    'line' => $member->line?->line_name,
                    'date_of_membership' => $member->created_at?->format('d-m-Y'),
                    'status' => $member->status,
                    'edit' => $edit,
                    'attendance_last_7_days' => $metric,
                    'attendance_percentage_last_7_days' => $metric['attendance_percentage'],
                ];
            })->values(),
        ]);
    }

    public function createTeam_old(Request $request)
    {
        $request->validate([
            'team_title'   => 'required',
            'team_owner'   => 'nullable|exists:users,id',
            'team_director' => 'required|exists:users,id',
            'status'       => 'required|in:Active,Inactive'
        ]);

        // Generate Team Code
        $year = date('Y');
        $lastTeam = Team::latest()->first();

        if ($lastTeam) {
            $lastNumber = (int) substr($lastTeam->team_code, -3);
            $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '001';
        }

        $teamCode = "AL_TEAM#{$year}#{$newNumber}";

        $team = Team::create([
            'team_code'     => $teamCode,
            'team_title'    => $request->team_title,
            'team_owner'    => $request->team_owner,
            'team_director' => $request->team_director,
            'creation_date' => now(),
            'status'        => $request->status,
            'team_highlights' => $request->team_highlights,
            'created_by'    => $request->user()->id
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Team created successfully',
            'data' => $team
        ]);
    }

    public function createTeam(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'distributor_id' => 'required|unique:users,distributor_id',
            'phone' => 'required|digits:10|unique:users,phone',
            'whatsapp_number' => 'nullable|digits:10',
            'star' => 'required|exists:roles,id',
            'level_id' => 'required|exists:levels,id',
            'upline_id' => 'required|exists:users,id',
            'line' => 'required|in:Left,Right',
            'password' => 'required|min:6',
            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $newUser = new User();
        $newUser->name = $request->name;
        $newUser->distributor_id = $request->distributor_id;
        $newUser->phone = $request->phone;
        $newUser->whatsapp_no = $request->whatsapp_number ?? $request->phone;
        $newUser->role = $request->star;
        $newUser->level_id = $request->level_id;
        $newUser->director_id = $user->id;
        $newUser->upline_id = $request->upline_id;
        $newUser->line_id = $request->line;
        $newUser->password = Hash::make($request->password);

        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/profile'), $filename);

            $newUser->profile_image = 'uploads/profile/' . $filename;
        }

        $newUser->save();

        return response()->json([
            'status' => true,
            'message' => 'Team member created successfully',
            'data' => [
                'id' => $newUser->id,
                'name' => $newUser->name,
                'phone' => $newUser->phone,
                'level' => $newUser->level->name ?? null,
                'star' => $newUser->roles->name ?? null,
                'join_date' => $newUser->created_at->format('d-m-Y'),
            ]
        ]);
    }

    public function editTeam($id)
    {
        $user = User::with(['roles', 'level', 'director', 'upline', 'line', 'skillLevel'])->findOrFail($id);

        return response()->json([
            'status' => true,
            'message' => 'Team details fetched successfully',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'distributor_id' => $user->distributor_id,
                'phone' => $user->phone,
                'email' => $user->email,
                'whatsapp_no' => $user->whatsapp_no,
                'star' => $user->role ?? null,
                'star_name' => optional($user->roles)->name,
                'level' => $user->level_id ?? null,
                'level_name' => optional($user->level)->name,
                'skill_level_id' => $user->skill_level_id ?? null,
                'skill_level_name' => optional($user->skillLevel)->name,
                'director' => $user->director_id ?? null,
                'director_name' => optional($user->director)->name,
                'upline_name' => optional($user->upline)->name,
                'upline_id' => $user->upline_id ?? null,
                'upline_distributor_id' => optional($user->upline)->distributor_id,
                'line' => $user->line_id ?? null,
                'line_name' => optional($user->line)->line_name,
                'profile_image'   => $user->profile_image
                    ? asset($user->profile_image)
                    : null,
                'password' => $user->show_password,
                'jump_in'  => $user->jump_in,
                'color' => ucfirst((string) ($user->user_color ?? 'none')),
                'user_color' => $user->user_color ?? 'none',
                'status' => $user->status,
            ]
        ]);
    }

    public function updateTeam_old(Request $request, $id)
    {
        $team = Team::findOrFail($id);

        $request->validate([
            'team_title'    => 'required',
            'team_owner'    => 'nullable|exists:users,id',
            'team_director' => 'required|exists:users,id',
            'status'        => 'required|in:Active,Inactive',
            'team_highlights' => 'nullable'
        ]);

        $team->update([
            'team_title'     => $request->team_title,
            'team_owner'     => $request->team_owner,
            'team_director'  => $request->team_director,
            'status'         => $request->status,
            'team_highlights' => $request->team_highlights,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Team updated successfully',
            'data' => $team
        ]);
    }

    public function updateTeam(Request $request, $id)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $member = User::find($id);

        if (!$member) {
            return response()->json([
                'status' => false,
                'message' => 'User not found'
            ], 404);
        }

       

        $request->validate([
            'distributor_id' => 'nullable|string|max:255',
            'director' => 'nullable|exists:users,id',
            'upline_id' => 'nullable|exists:users,id',
            'line' => 'nullable',
            'skill_level_id' => 'nullable|exists:skill_levels,id',
            'jump_in' => 'nullable|in:Get In,NA',
            'color' => 'nullable|in:none,red,green,None,Red,Green',
            'user_color' => 'nullable|in:none,red,green,None,Red,Green',
        ]);

        if ($request->filled('name')) {
            $member->name = $request->name;
        }

        if ($request->filled('distributor_id')) {
            $member->distributor_id = $request->distributor_id;
        }

        if ($request->filled('phone')) {
            $member->phone = $request->phone;
        }

        if ($request->filled('whatsapp_no')) {
            $member->whatsapp_no = $request->whatsapp_no;
        }

        if ($request->filled('star')) {
            $member->role = $request->star;
        }

        if ($request->filled('level_id')) {
            $member->level_id = $request->level_id;
        }

        // Only allow director to update skill_level_id (not self-update)
        if ($request->filled('skill_level_id')) {
            if ($member->id == $user->id) {
                // User cannot change their own skill_level_id
                return response()->json([
                    'status' => false,
                    'message' => 'You cannot change your own skill level'
                ], 403);
            }
            $member->skill_level_id = $request->skill_level_id;
        }

        if ($request->filled('director')) {
            $member->director_id = $request->director;
        }

        if ($request->filled('upline_id')) {
            $member->upline_id = $request->upline_id;
        }

        if ($request->filled('line')) {
            $member->line_id = $request->line; // adjust if needed
        }

        if ($request->filled('jump_in')) {
            $member->jump_in = $request->jump_in;
        }

        $requestedColor = $request->input('color', $request->input('user_color'));
        if ($requestedColor !== null && $requestedColor !== '') {
            $member->user_color = strtolower((string) $requestedColor);
        }

        if ($request->filled('password')) {
            $member->password = Hash::make($request->password);
        }

        if ($request->hasFile('profile_image')) {

            if ($member->profile_image && file_exists(public_path($member->profile_image))) {
                unlink(public_path($member->profile_image));
            }

            $file = $request->file('profile_image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

            $file->move(public_path('uploads/profile'), $filename);

            $member->profile_image = 'uploads/profile/' . $filename;
        }

        $member->save();

        return response()->json([
            'status' => true,
            'message' => 'Team member updated successfully',
            'data' => [
                'id' => $member->id,
                'name' => $member->name,
                'distributor_id' => $member->distributor_id,
                'phone' => $member->phone,
                'director' => $member->director_id,
                'upline_id' => $member->upline_id,
                'line' => $member->line_id,
                'jump_in' => $member->jump_in,
                'color' => ucfirst((string) ($member->user_color ?? 'none')),
                'user_color' => $member->user_color ?? 'none',
                'level' => $member->level->name ?? null,
                'star' => $member->roles->name ?? null,
                'profile_image' => $member->profile_image ? asset($member->profile_image) : null,
            ]
        ]);
    }

    public function jumpInOptions()
    {
        $options = [
            [
                'id' => 1,
                'name' => 'Get In'
            ],
            [
                'id' => 2,
                'name' => 'NA'
            ]
        ];

        return response()->json([
            'status' => true,
            'message' => 'Jump In options fetched successfully',
            'data' => $options
        ]);
    }

    public function starAboveDirectors(Request $request)
    {
        // Following admin panel logic: return users with level_id in [23, 24, 25]
        // (Star Director, Diamond Director, Crown Director levels)
        $users = User::where('status', 'Active')
            ->whereIn('level_id', [23, 24, 25])
            ->with(['level', 'roles'])
            ->orderBy('name')
            ->get();

        $mappedUsers = $users->map(function (User $user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'distributor_id' => $user->distributor_id,
                'status' => $user->status,
            ];
        })->values();

        return response()->json([
            'status' => true,
            'message' => 'Star & above directors fetched successfully',
            'total' => $mappedUsers->count(),
            'data' => $mappedUsers,
        ]);
    }

    public function deleteTeam($id)
    {
        $team = Team::find($id);

        if (!$team) {
            return response()->json([
                'status' => false,
                'message' => 'Team not found'
            ], 404);
        }

        // delete related members first (if not cascade)
        $team->members()->delete();

        $team->delete();

        return response()->json([
            'status' => true,
            'message' => 'Team deleted successfully'
        ]);
    }

    public function addMember(Request $request)
    {
        $request->validate([
            'team_id'    => 'required|exists:teams,id',
            'member_id'    => 'required|exists:users,id',
            // 'order_no'   => 'nullable|numeric',
            'referred_by' => 'nullable|exists:users,id',
            'status'     => 'required|in:Active,Inactive,BlackList',
        ]);

        if (TeamMember::where('user_id', $request->member_id)->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'User already in a team'
            ], 400);
        }

        $member = TeamMember::create([
            'team_id'     => $request->team_id,
            'user_id'     => $request->member_id,
            // 'order_no'    => $request->order_no,
            'referred_by' => $request->referred_by,
            'status'      => $request->status,
        ]);

        Team::where('id', $request->team_id)->increment('total_members');

        return response()->json([
            'status' => true,
            'message' => 'Member added successfully',
            'data' => $member
        ]);
    }

    public function getContent(Request $request)
    {
        // Normal links are returned untouched.  A Mux-linked Content record
        // receives a URL signed from the current token each time the mobile
        // app asks for the list, avoiding the old expired `contents.link`.
        $contentsQuery = Content::mobileDisplayOrder();
        if (Schema::hasTable('mux_videos')) {
            $contentsQuery->with('muxVideo');
        }
        $contents = $contentsQuery->get();

        return response()->json([
            'status' => true,
            'message' => 'Content list fetched successfully',
            'total' => $contents->count(),
            'data' => $contents->map(function ($item) {

                return [
                    'id'    => $item->id,
                    'title' => $item->title,
                    'type'  => $item->type, // video / document / link
                    'description' => $item->description,

                    // âœ… For UI handling (important)
                    'video_type' => $item->type == 'video'
                        ? (filter_var($item->video_url, FILTER_VALIDATE_URL) ? 'url' : 'upload')
                        : null,

                    'video_url' => $item->video_url
                        ? (filter_var($item->video_url, FILTER_VALIDATE_URL)
                            ? $item->video_url
                            : asset($item->video_url))
                        : null,

                    'file' => $item->file
                        ? asset($item->file)
                        : null,

                    'link' => $item->relationLoaded('muxVideo') && $item->muxVideo
                        ? $item->muxVideo->publicWatchUrl()
                        : $item->link,
                    'passcode' => $item->passcode,

                    'category' => $item->category,
                    'created_at' => $item->created_at->format('d-m-Y'),
                ];
            })
        ]);
    }

    public function getContentSearch(Request $request)
    {
        $query = Content::mobileDisplayOrder();
        if (Schema::hasTable('mux_videos')) {
            $query->with('muxVideo');
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $query->where('category', 'LIKE', '%' . $request->search . '%');
        }

        $contents = $query->get();

        return response()->json([
            'status' => true,
            'message' => 'Content list fetched successfully',
            'total' => $contents->count(),
            'data' => $contents->map(function ($item) {

                return [
                    'id'    => $item->id,
                    'title' => $item->title,
                    'type'  => $item->type,
                    'description' => $item->description,

                    'video_type' => $item->type == 'video'
                        ? (filter_var($item->video_url, FILTER_VALIDATE_URL) ? 'url' : 'upload')
                        : null,

                    'video_url' => $item->video_url
                        ? (filter_var($item->video_url, FILTER_VALIDATE_URL)
                            ? $item->video_url
                            : asset($item->video_url))
                        : null,

                    'file' => $item->file ? asset($item->file) : null,
                    'link' => $item->relationLoaded('muxVideo') && $item->muxVideo
                        ? $item->muxVideo->publicWatchUrl()
                        : $item->link,
                    'passcode' => $item->passcode,
                    'category' => $item->category,
                    'created_at' => $item->created_at->format('d-m-Y'),
                ];
            })
        ]);
    }

    public function logPlay(Request $request, $id)
    {
        $content = Content::findOrFail($id);

        if ($request->has('passcode')) {
            if ($content->passcode && $request->passcode !== $content->passcode) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid passcode',
                ], 422);
            }
        }

        ContentPlayLog::create([
            'user_id' => $request->user()->id,
            'content_id' => $content->id,
            'played_at' => now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Video play activity logged successfully',
        ]);
    }

    public function photoDisplay(Request $request)
    {
        $query = PhotoDisplay::query()
            ->where('display_type', PhotoDisplay::TYPE_DISPLAY_1)
            ->where('status', 'Active')
            ->latest('id');

        if ($request->filled('search')) {
            $query->where(function ($builder) use ($request) {
                $builder->where('title', 'LIKE', '%' . $request->search . '%');
            });
        }

        $photoDisplays = $query->get();

        return response()->json([
            'status' => true,
            'message' => 'Photo display 1 list fetched successfully',
            'total' => $photoDisplays->count(),
            'data' => $photoDisplays->map(fn($item) => $this->transformPhotoDisplay($item)),
        ]);
    }

    public function photoDisplayView($id)
    {
        $photoDisplay = PhotoDisplay::where('id', $id)
            ->where('display_type', PhotoDisplay::TYPE_DISPLAY_1)
            ->where('status', 'Active')
            ->first();

        if (!$photoDisplay) {
            return response()->json([
                'status' => false,
                'message' => 'Photo display not found'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Photo display 1 fetched successfully',
            'data' => $this->transformPhotoDisplay($photoDisplay),
        ]);
    }

    public function photoDisplay2(Request $request)
    {
        $query = PhotoDisplay::query()
            ->where('display_type', PhotoDisplay::TYPE_DISPLAY_2)
            ->where('status', 'Active')
            ->latest('id');

        if ($request->filled('search')) {
            $query->where(function ($builder) use ($request) {
                $builder->where('title', 'LIKE', '%' . $request->search . '%');
            });
        }

        $photoDisplays = $query->get();

        return response()->json([
            'status' => true,
            'message' => 'Photo display 2 list fetched successfully',
            'total' => $photoDisplays->count(),
            'data' => $photoDisplays->map(fn($item) => $this->transformPhotoDisplay($item)),
        ]);
    }

    public function photoDisplay2View($id)
    {
        $photoDisplay = PhotoDisplay::where('id', $id)
            ->where('display_type', PhotoDisplay::TYPE_DISPLAY_2)
            ->where('status', 'Active')
            ->first();

        if (!$photoDisplay) {
            return response()->json([
                'status' => false,
                'message' => 'Photo display 2 not found'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Photo display 2 fetched successfully',
            'data' => $this->transformPhotoDisplay($photoDisplay),
        ]);
    }

    private function transformPhotoDisplay($item): array
    {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'image' => $item->image ? asset($item->image) : null,
            'status' => $item->status,
            'display_type' => $item->display_type,
            'created_at' => $item->created_at?->format('d-m-Y h:i A'),
        ];
    }

    public function supplementsAlarm()
    {
        $user = request()->user();

        $alarms = SupplementAlarm::with(['sessionTitle', 'createdByAdmin'])
            ->where('user_id', $user->id)
            ->when(request()->filled('status'), function ($query) {
                $query->where('status', request('status'));
            })
            ->when(request()->filled('session_title_id'), function ($query) {
                $query->where('session_title_id', request('session_title_id'));
            })
            ->orderByRaw("FIELD(session_title, 'Morning', 'Lunch', 'Night')")
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Supplements alarm list fetched successfully',
            'total' => $alarms->count(),
            'data' => $alarms->map(fn($item) => $this->transformSupplementAlarm($item)),
        ]);
    }

    public function supplementsAlarmView($id)
    {
        $alarm = SupplementAlarm::with(['sessionTitle', 'createdByAdmin'])
            ->where('id', $id)
            ->where('user_id', request()->user()->id)
            ->first();

        if (!$alarm) {
            return response()->json([
                'status' => false,
                'message' => 'Supplements alarm not found'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Supplements alarm fetched successfully',
            'data' => $this->transformSupplementAlarm($alarm),
        ]);
    }

    public function createSupplementAlarm(Request $request)
    {
        $user = $request->user();
        $payload = $this->validatedSupplementAlarmPayload($request, $user);
        $alarm = SupplementAlarm::create($payload)->load(['sessionTitle', 'createdByAdmin']);

        return response()->json([
            'status' => true,
            'message' => 'Supplements alarm created successfully',
            'data' => $this->transformSupplementAlarm($alarm),
        ]);
    }

    public function updateSupplementAlarm(Request $request, $id)
    {
        $user = $request->user();
        $alarm = SupplementAlarm::query()
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$alarm) {
            return response()->json([
                'status' => false,
                'message' => 'Supplements alarm not found'
            ], 404);
        }

        $alarm->update($this->validatedSupplementAlarmPayload($request, $user));
        $alarm->load(['sessionTitle', 'createdByAdmin']);

        return response()->json([
            'status' => true,
            'message' => 'Supplements alarm updated successfully',
            'data' => $this->transformSupplementAlarm($alarm),
        ]);
    }

    public function deleteSupplementAlarm(Request $request, $id)
    {
        $alarm = SupplementAlarm::query()
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$alarm) {
            return response()->json([
                'status' => false,
                'message' => 'Supplements alarm not found'
            ], 404);
        }

        $alarm->delete();

        return response()->json([
            'status' => true,
            'message' => 'Supplements alarm deleted successfully',
        ]);
    }

    public function sessionTitles()
    {
        $titles = SessionTitle::query()->active()->orderBy('id')->get();

        return response()->json([
            'status' => true,
            'message' => 'Session title list fetched successfully',
            'total' => $titles->count(),
            'data' => $titles->map(function ($title) {
                return [
                    'id' => $title->id,
                    'name' => $title->name,
                    'status' => $title->status,
                ];
            }),
        ]);
    }

    public function discussionSessions(Request $request)
    {
        $userId = (int) $request->user()->id;

        $sessions = SessionSchedule::query()
            ->where('session_type', 'discussion')
            ->where(function ($query) use ($userId) {
                $query->whereJsonContains('selected_user_ids', $userId)
                    ->orWhere('created_by', $userId);
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('session_name', 'like', '%' . $request->search . '%');
            })
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Discussion sessions fetched successfully',
            'total' => $sessions->count(),
            'data' => $sessions->map(fn(SessionSchedule $session) => $this->transformDiscussionSession($session)),
        ]);
    }

    public function createDiscussionSession(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->skill_level_id != 3) {
            return response()->json([
                'status' => false,
                'message' => 'Only Duplication Mode users can create discussion sessions',
            ], 403);
        }

        $session = SessionSchedule::create(array_merge(
            $this->validatedDiscussionSessionPayload($request),
            ['created_by' => $request->user()->id]
        ));

        return response()->json([
            'status' => true,
            'message' => 'Discussion session created successfully',
            'data' => $this->transformDiscussionSession($session),
        ]);
    }

    public function discussionSessionView(Request $request, $id)
    {
        $user = $request->user();
        if (!$user || $user->skill_level_id != 3) {
            return response()->json([
                'status' => false,
                'message' => 'Only Duplication Mode users can view discussion sessions',
            ], 403);
        }

        $audienceIds = $this->discussionSessionAudienceIds($user);

        $session = SessionSchedule::query()
            ->where('session_type', 'discussion')
            ->whereIn('created_by', $audienceIds)
            ->find($id);

        if (!$session) {
            return response()->json([
                'status' => false,
                'message' => 'Discussion session not found',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Discussion session fetched successfully',
            'data' => $this->transformDiscussionSession($session),
        ]);
    }

    public function updateDiscussionSession(Request $request, $id)
    {
        $user = $request->user();
        if (!$user || $user->skill_level_id != 3) {
            return response()->json([
                'status' => false,
                'message' => 'Only Duplication Mode users can update discussion sessions',
            ], 403);
        }

        $audienceIds = $this->discussionSessionAudienceIds($user);

        $session = SessionSchedule::query()
            ->where('session_type', 'discussion')
            ->whereIn('created_by', $audienceIds)
            ->find($id);

        if (!$session) {
            return response()->json([
                'status' => false,
                'message' => 'Discussion session not found',
            ], 404);
        }

        $session->update($this->validatedDiscussionSessionPayload($request));

        return response()->json([
            'status' => true,
            'message' => 'Discussion session updated successfully',
            'data' => $this->transformDiscussionSession($session->fresh()),
        ]);
    }

    public function deleteDiscussionSession(Request $request, $id)
    {
        $user = $request->user();
        if (!$user || $user->skill_level_id != 3) {
            return response()->json([
                'status' => false,
                'message' => 'Only Duplication Mode users can delete discussion sessions',
            ], 403);
        }

        $audienceIds = $this->discussionSessionAudienceIds($user);

        $session = SessionSchedule::query()
            ->where('session_type', 'discussion')
            ->whereIn('created_by', $audienceIds)
            ->find($id);

        if (!$session) {
            return response()->json([
                'status' => false,
                'message' => 'Discussion session not found',
            ], 404);
        }

        $session->delete();

        return response()->json([
            'status' => true,
            'message' => 'Discussion session deleted successfully',
        ]);
    }

    private function validatedSupplementAlarmPayload(Request $request, User $user): array
    {
        $validated = $request->validate([
            'session_title_id' => 'required|exists:session_titles,id',
            'session_time' => 'required|date_format:H:i',
            'description' => 'nullable|string',
            'status' => 'required|in:Active,Inactive',
        ]);

        $sessionTitle = SessionTitle::query()->findOrFail($validated['session_title_id']);

        return [
            'session_title_id' => $sessionTitle->id,
            'session_title' => $sessionTitle->name,
            'user_id' => $user->id,
            'session_time' => $validated['session_time'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
        ];
    }

    private function transformSupplementAlarm($alarm): array
    {
        return [
            'id' => $alarm->id,
            'user_id' => $alarm->user_id,
            'session_title_id' => $alarm->session_title_id,
            'session_title' => $alarm->resolved_session_title,
            'session_time' => Carbon::parse($alarm->session_time)->format('h:i A'),
            'session_time_24' => Carbon::parse($alarm->session_time)->format('H:i'),
            'description' => $alarm->description,
            'created_by_admin_user_id' => $alarm->created_by_admin_user_id,
            'created_by_admin_name' => $alarm->createdByAdmin?->name,
            'status' => $alarm->status,
            'created_at' => $alarm->created_at?->format('d-m-Y h:i A'),
            'updated_at' => $alarm->updated_at?->format('d-m-Y h:i A'),
        ];
    }

    private function ensureDirectorDesignatedApiUser(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $user->loadMissing('roles.designation');

        if (!$this->isDirectorDesignatedUser($user)) {
            return response()->json([
                'status' => false,
                'message' => 'This user is not allowed to view this resource. Only Director designated users can access discussion session APIs.',
            ], 200);
        }

        return null;
    }

    private function isDirectorDesignatedUser(User $user): bool
    {
        $designationName = (string) optional($user->roles)->designation?->name;
        return in_array($designationName, ['Director', 'Duplication Mode'], true);
    }

    private function lastSevenDaysAttendanceMetricsForUsers(array $userIds, ZoomSessionService $zoomSessionService): array
    {
        $userIds = array_values(array_unique(array_map('intval', array_filter($userIds))));

        if (empty($userIds)) {
            return [];
        }

        $timezone = 'Asia/Kolkata';
        $today = Carbon::now($timezone)->startOfDay();
        $rangeStart = $today->copy()->subDays(6);
        $allSessions = SessionSchedule::query()
            ->where('status', 1)
            ->whereNotNull('zoom_meeting_id')
            ->get();

        $scheduledSessionIdsByDate = [];
        $allScheduledSessionIds = [];
        $totalScheduledSessions = 0;

        for ($offset = 0; $offset < 7; $offset++) {
            $date = $rangeStart->copy()->addDays($offset);
            $dateString = $date->toDateString();
            $scheduledIds = $allSessions
                ->filter(fn(SessionSchedule $session) => $zoomSessionService->occursOnDate($session, $date))
                ->pluck('id')
                ->map(fn($sessionId) => (int) $sessionId)
                ->values()
                ->all();

            if (empty($scheduledIds)) {
                continue;
            }

            $scheduledSessionIdsByDate[$dateString] = $scheduledIds;
            $allScheduledSessionIds = array_merge($allScheduledSessionIds, $scheduledIds);
            $totalScheduledSessions += count($scheduledIds);
        }

        $defaultMetric = [
            'range_start' => $rangeStart->toDateString(),
            'range_end' => $today->toDateString(),
            'attended_sessions' => 0,
            'total_sessions' => $totalScheduledSessions,
            'attendance_percentage' => 0,
        ];

        if ($totalScheduledSessions === 0 || empty($scheduledSessionIdsByDate)) {
            return collect($userIds)->mapWithKeys(fn($userId) => [$userId => $defaultMetric])->all();
        }

        $attendanceRecords = Attendance::query()
            ->whereIn('user_id', $userIds)
            ->whereBetween('date', [$rangeStart->toDateString(), $today->toDateString()])
            ->whereIn('status', ['Full', 'Half', 'Joined'])
            ->whereIn('session', array_values(array_unique($allScheduledSessionIds)))
            ->get(['user_id', 'date', 'session']);

        $attendedByUser = [];

        foreach ($attendanceRecords as $record) {
            $scheduledIdsForDate = $scheduledSessionIdsByDate[$record->date] ?? [];

            if (!in_array((int) $record->session, $scheduledIdsForDate, true)) {
                continue;
            }

            $attendedByUser[(int) $record->user_id][$record->date . ':' . (int) $record->session] = true;
        }

        $metrics = [];

        foreach ($userIds as $userId) {
            $attendedSessions = isset($attendedByUser[$userId]) ? count($attendedByUser[$userId]) : 0;
            $metrics[$userId] = [
                'range_start' => $rangeStart->toDateString(),
                'range_end' => $today->toDateString(),
                'attended_sessions' => $attendedSessions,
                'total_sessions' => $totalScheduledSessions,
                'attendance_percentage' => $totalScheduledSessions > 0
                    ? round(($attendedSessions / $totalScheduledSessions) * 100, 2)
                    : 0,
            ];
        }

        return $metrics;
    }

    private function emptyAttendanceMetric(): array
    {
        $today = Carbon::now('Asia/Kolkata')->startOfDay();

        return [
            'range_start' => $today->copy()->subDays(6)->toDateString(),
            'range_end' => $today->toDateString(),
            'attended_sessions' => 0,
            'total_sessions' => 0,
            'attendance_percentage' => 0,
        ];
    }

    private function validatedDiscussionSessionPayload(Request $request): array
    {
        $validated = $request->validate([
            'session_name' => 'required|string|max:255',
            'from_time' => 'required',
            'to_time' => 'required',
            'day' => 'required|array|min:1',
            'day.*' => 'required|string',
            'zoom_link' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',
            'status' => 'nullable|in:0,1',
            'selected_user_ids' => 'nullable|array',
            'selected_user_ids.*' => 'integer|exists:users,id',
        ]);

        return [
            'session_name' => $validated['session_name'],
            'session_type' => 'discussion',
            'from_time' => $validated['from_time'],
            'to_time' => $validated['to_time'],
            'day' => $validated['day'],
            'min_attendance_minutes' => 0,
            'zoom_link' => $validated['zoom_link'] ?? '',
            'zoom_meeting_id' => null,
            'zoom_start_url' => null,
            'zoom_join_url' => null,
            'remarks' => $validated['remarks'] ?? null,
            'status' => empty($validated['status']) ? 0 : 1,
            'selected_user_ids' => $validated['selected_user_ids'] ?? [],
        ];
    }

    private function transformDiscussionSession(SessionSchedule $session): array
    {
        // Fetch selected users with their ID and name
        $selectedUsers = [];
        if (!empty($session->selected_user_ids) && is_array($session->selected_user_ids)) {
            $selectedUsers = User::whereIn('id', $session->selected_user_ids)
                ->select('id', 'name')
                ->get()
                ->map(fn($user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                ])
                ->toArray();
        }

        return [
            'id' => $session->id,
            'session_name' => $session->session_name,
            'session_type' => $session->session_type,
            'from_time' => $session->from_time,
            'from_time_12h' => Carbon::parse($session->from_time)->format('h:i A'),
            'to_time' => $session->to_time,
            'to_time_12h' => Carbon::parse($session->to_time)->format('h:i A'),
            'day' => $session->day ?? [],
            'zoom_link' => $session->zoom_link,
            'remarks' => $session->remarks,
            'status' => (int) $session->status,
            'selected_users' => $selectedUsers,
            'selected_user_count' => count($selectedUsers),
            'created_at' => $session->created_at?->format('d-m-Y h:i A'),
            'updated_at' => $session->updated_at?->format('d-m-Y h:i A'),
        ];
    }

    public function reportList(Request $request)
    {
        $user = $request->user();

        $reports = GeneratedReport::visibleToUser($user)
            ->with(['userFiles' => function ($builder) use ($user) {
                $builder->where('user_id', $user->id)->latest('created_at');
            }])
            ->latest('created_at')
            ->get();

        $data = [];

        foreach ($reports as $report) {
            $userFile = $report->userFiles->first();

            $data[] = [
                'id' => $report->id,
                'report_title' => $report->report_title,
                'row_count' => $report->row_count,
                'column_count' => $report->column_count,
                'csv_download_url' => url('/api/report/' . $report->id . '/download-csv'),
                'has_uploaded_file' => (bool) $userFile,
                'uploaded_file' => $userFile ? asset($userFile->file_path) : null,
                'uploaded_at' => $userFile?->created_at?->format('d-m-Y h:i A'),
                'created_at' => $report->created_at?->format('d-m-Y h:i A'),
            ];
        }

        return response()->json([
            'status' => true,
            'message' => 'Report list fetched successfully',
            'total' => $reports->count(),
            'data' => $data,
        ]);
    }

    public function reportView(Request $request, $id)
    {
        $user = $request->user();

        $report = GeneratedReport::visibleToUser($user)
            ->where('id', $id)
            ->first();

        if (!$report) {
            return response()->json([
                'status' => false,
                'message' => 'Report not found'
            ], 404);
        }

        $userFile = $report->userFiles()->where('user_id', $user->id)->latest('created_at')->first();

        return response()->json([
            'status' => true,
            'message' => 'Report details fetched successfully',
            'data' => [
                'id' => $report->id,
                'report_title' => $report->report_title,
                'row_count' => $report->row_count,
                'column_count' => $report->column_count,
                'cell_data' => $report->cell_data,
                'csv_download_url' => url('/api/report/' . $report->id . '/download-csv'),
                'has_uploaded_file' => (bool) $userFile,
                'uploaded_file' => $userFile ? asset($userFile->file_path) : null,
                'uploaded_file_name' => $userFile?->original_name,
                'uploaded_at' => $userFile?->created_at?->format('d-m-Y h:i A'),
                'created_at' => $report->created_at?->format('d-m-Y h:i A'),
            ]
        ]);
    }

    public function downloadReportCsv(Request $request, $id)
    {
        $user = $request->user();

        $report = GeneratedReport::visibleToUser($user)
            ->where('id', $id)
            ->first();

        if (!$report) {
            return response()->json([
                'status' => false,
                'message' => 'Report not found'
            ], 404);
        }

        $fileName = $this->reportCsvFileName($report->report_title, $report->id);
        $rows = $report->cell_data ?? [];

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');

            foreach ($rows as $row) {
                $normalizedRow = is_array($row) ? array_map(function ($cell) {
                    return is_scalar($cell) || $cell === null ? (string) $cell : json_encode($cell);
                }, $row) : [(string) $row];

                fputcsv($handle, $normalizedRow);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function uploadReportFile(Request $request, $id)
    {
        $user = $request->user();

        $report = GeneratedReport::visibleToUser($user)
            ->where('id', $id)
            ->first();

        if (!$report) {
            return response()->json([
                'status' => false,
                'message' => 'Report not found'
            ], 404);
        }

        $validated = $request->validate([
            'file' => 'required|file|max:10240',
        ]);

        $extension = strtolower($validated['file']->getClientOriginalExtension());

        if (!in_array($extension, ['xlsx', 'xls', 'csv'], true)) {
            return response()->json([
                'status' => false,
                'message' => 'The file field must be a file of type: xlsx, xls, csv.',
                'errors' => [
                    'file' => ['The file field must be a file of type: xlsx, xls, csv.'],
                ],
            ], 422);
        }

        $directory = public_path('uploads/report-files');
        File::ensureDirectoryExists($directory);

        $existingFile = GeneratedReportUserFile::where('generated_report_id', $report->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existingFile && $existingFile->file_path && file_exists(public_path($existingFile->file_path))) {
            unlink(public_path($existingFile->file_path));
        }

        $file = $validated['file'];
        $filename = time() . '_' . $user->id . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
        $file->move($directory, $filename);

        $userFile = GeneratedReportUserFile::updateOrCreate(
            [
                'generated_report_id' => $report->id,
                'user_id' => $user->id,
            ],
            [
                'file_path' => 'uploads/report-files/' . $filename,
                'original_name' => $file->getClientOriginalName(),
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Report file uploaded successfully',
            'data' => [
                'id' => $userFile->id,
                'report_id' => $report->id,
                'file_name' => $userFile->original_name,
                'file_url' => asset($userFile->file_path),
                'uploaded_at' => $userFile->updated_at?->format('d-m-Y h:i A'),
            ],
        ]);
    }

    private function reportCsvFileName(string $title, int $id): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9]+/', '-', strtolower($title));
        $sanitized = trim($sanitized ?? 'report', '-');

        if ($sanitized === '') {
            $sanitized = 'report';
        }

        return $sanitized . '-' . $id . '.csv';
    }

    public function director(Request $request)
    {
        // Get all directors - only role IDs 20-25 are director levels
        $directors = User::where('status', 'Active')
            ->whereIn('level_id', [20, 21, 22, 23, 24, 25])
            ->orderBy('name')
            ->get();

        // Always include admin user as a director option
        $adminUser = User::where('id', 1)->orWhere('email', 'admin@gmail.com')->first();
        if ($adminUser && !$directors->contains('id', $adminUser->id)) {
            $directors->push($adminUser);
            $directors = $directors->sortBy('name')->values();
        }

        $mappedDirectors = $directors->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
            ];
        })->values();

        return response()->json([
            'status' => true,
            'message' => 'Directors fetched successfully',
            'data' => $mappedDirectors
        ]);
    }

    public function skillLevel()
    {
        $skillLevels = SkillLevel::get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'code' => $item->code,
                ];
            });

        return response()->json([
            'status' => true,
            'message' => 'Skill levels fetched successfully',
            'data' => $skillLevels
        ]);
    }

    public function level()
    {
        // Following admin panel logic: returns Roles (not Levels), excluding admin
        // Custom ordering: New Joiner, Senior Distributor, Assistant Bronze Director, 
        // Non Qualified Director, then Bronze to Crown directors
        $levels = Role::where('id', '!=', 1)
            ->orderByRaw("CASE id 
                WHEN 17 THEN 1 
                WHEN 32 THEN 2 
                WHEN 31 THEN 3 
                WHEN 30 THEN 4 
                WHEN 20 THEN 5 
                WHEN 21 THEN 6 
                WHEN 22 THEN 7 
                WHEN 23 THEN 8 
                WHEN 24 THEN 9 
                WHEN 25 THEN 10 
                ELSE 99 
            END")
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                ];
            });

        return response()->json([
            'status' => true,
            'message' => 'Level fetched successfully',
            'data' => $levels
        ]);
    }

    public function line()
    {
        $lines = Line::get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'line_name' => $item->line_name,
                ];
            });

        return response()->json([
            'status' => true,
            'message' => 'Line fetched successfully',
            'data' => $lines
        ]);
    }

    public function upline(Request $request)
    {
        $uplines = app(\App\Services\DownlineSkillCountService::class)
            ->membersQuery($request->user(), true)
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$request->user()->id])
            ->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'distributor_id']);

        return response()->json([
            'status' => true,
            'message' => 'upline list fetched successfully',
            'data' => $uplines,
        ]);
    }

    public function getSponsors(Request $request)
    {
        $users = app(\App\Services\DownlineSkillCountService::class)
            ->membersQuery($request->user(), true)
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$request->user()->id])
            ->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'distributor_id']);

        return response()->json([
            'status' => true,
            'message' => 'Sponsors fetched successfully',
            'data' => $users,
        ]);
    }

    public function roles()
    {
        $rolesQuery = Role::whereNotIn('id', [1, 10]);

        if (Schema::hasTable('designations')) {
            $directorDesignationId = Designation::query()->where('name', 'Director')->value('id');
            if ($directorDesignationId) {
                $rolesQuery->where(function ($query) use ($directorDesignationId) {
                    $query->whereNull('designation_id')
                        ->orWhere('designation_id', '!=', $directorDesignationId);
                });
            }
        }

        $roles = $rolesQuery->get()
            ->reject(fn($item) => strtolower(trim((string) $item->name)) === 'admin')
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                ];
            })
            ->values();

        return response()->json([
            'status' => true,
            'message' => 'Star & Above fetched successfully',
            'data' => $roles
        ]);
    }

    public function homepage(Request $request, ZoomSessionService $zoomSessionService)
    {
        $generalSetting = GeneralSetting::first();
        $zoomMeetingLinkVisible = $generalSetting?->zoom_meeting_link ?? true;
        // CACHE BUSTER: 2026-07-06 14:12:00 - Simplified loading
        $user = $request->user();
        
        // Reload user with eager loading
        $user = User::findOrFail($user->id);
        $user->load('emoji');
        $user->load('skillLevel');
        
        // Load upline and its relationships
        if ($user->upline_id) {
            $user->load('upline');
            if ($user->upline) {
                $user->upline->load(['skillLevel', 'level']);
            }
        } // âœ… FIXED

        $setting = SessionSetting::first();
        $now = now();

        $sessions = SessionSchedule::all();

        foreach ($sessions as $session) {

            $sessionTime = \Carbon\Carbon::parse($session->to_time);

            if ($now->diffInMinutes($sessionTime, false) == $setting->reminder_before) {

                $exists = Notification::where('title', 'Session Starting Soon')
                    ->whereDate('created_at', now()->toDateString())
                    ->exists();

                if (!$exists) {
                    User::chunk(100, function ($users) use ($session) {
                        foreach ($users as $u) {
                            Notification::create([
                                'user_id' => $u->id,
                                'title' => 'Session Starting Soon',
                                'message' => 'Session starts at ' . $session->start_time,
                            ]);
                        }
                    });
                }
            }

            if ($now->diffInMinutes($sessionTime, false) == -$setting->reminder_after) {

                $exists = Notification::where('title', 'Session Started')
                    ->whereDate('created_at', now()->toDateString())
                    ->exists();

                if (!$exists) {
                    User::chunk(100, function ($users) {
                        foreach ($users as $u) {
                            Notification::create([
                                'user_id' => $u->id,
                                'title' => 'Session Started',
                                'message' => 'Session is now live',
                            ]);
                        }
                    });
                }
            }

            if ($now->diffInMinutes($sessionTime, false) == -$setting->reminder_after2) {

                $exists = Notification::where('title', 'Session Reminder')
                    ->whereDate('created_at', now()->toDateString())
                    ->exists();

                if (!$exists) {
                    User::chunk(100, function ($users) {
                        foreach ($users as $u) {
                            Notification::create([
                                'user_id' => $u->id,
                                'title' => 'Session Reminder',
                                'message' => 'Donâ€™t miss your ongoing session',
                            ]);
                        }
                    });
                }
            }
        }

        $live_counts = $this->currentDayZoomSessionCounts(Carbon::now('Asia/Kolkata'), $zoomSessionService)
            ->map(function (array $session) {
                return [
                    'id' => $session['session_id'],
                    'session_name' => $session['session_name'],
                    'full_count' => $session['full_count'],
                    'half_count' => $session['half_count'],
                    'total_present' => $session['total_present'],
                ];
            })
            ->values();

        // The dashboard needs the server-calculated Crown Attendance result,
        // rather than deriving a label from answers in the mobile app.
        $latestExperience = Schema::hasTable('daily_level_attempts')
            ? DailyLevelAttempt::query()
                ->where('user_id', $user->id)
                ->orderByDesc('attempt_date')
                ->orderByDesc('id')
                ->first(['level_number', 'attempt_date', 'experience_score', 'experience_status', 'passed'])
            : null;
        $experienceTracking = [
            'day' => $latestExperience?->level_number,
            'attempt_date' => $latestExperience?->attempt_date,
            'experience_score' => $latestExperience?->experience_score,
            'experience_status' => $latestExperience?->experience_status,
            'day_completed' => $latestExperience ? (bool) $latestExperience->passed : false,
        ];

        $notifications = Notification::where('user_id', $user->id)
            ->latest()
            ->take(10)
            ->get();
        $director_users_count = User::where('status', 'Active')
            ->where('upline_id', $user->id)
            ->count();

        // Homepage totals include every descendant in this user's upline chain.
        $uplineCounts = app(\App\Services\DownlineSkillCountService::class)->forUser($user);
        $learning_mode_count = $uplineCounts[1];
        $teaching_mode_count = $uplineCounts[2];
        $duplication_mode_count = $uplineCounts[3];

        // Check skill level directly (using skill_level_id)
        // 1 = Learning Mode (LM), 2 = Teaching Mode (TM), 3 = Duplication Mode (DM)
        $skillLevelId = (int) ($user->skill_level_id ?? 0);

        // Default access flags - all true
        $accessWorkAreaModule = true;
        $accessBuildTeam = true;
        $accessDiscussionSessionSetup = false;
        $accessBannerManagement = true;
        $accessViewReports = true;
        $accessUserColor = false; // Only true for DM

        // Apply skill level specific access logic
        if ($skillLevelId === 1) {
            // LM (Learning Mode): Only access_work_area_module = true
            $accessWorkAreaModule = true;
            $accessBuildTeam = false;
            $accessDiscussionSessionSetup = false;
            $accessBannerManagement = false;
            $accessViewReports = false;
            $accessUserColor = false;
        } elseif ($skillLevelId === 2) {
            // TM (Teaching Mode): access_discussion_session_setup = false, others true
            $accessWorkAreaModule = true;
            $accessBuildTeam = true;
            $accessDiscussionSessionSetup = false;
            $accessBannerManagement = true;
            $accessViewReports = true;
            $accessUserColor = false;
        } elseif ($skillLevelId === 3) {
            // DM (Duplication Mode): access_discussion_session_setup = true, others true
            $accessWorkAreaModule = true;
            $accessBuildTeam = true;
            $accessDiscussionSessionSetup = true;
            $accessBannerManagement = true;
            $accessViewReports = true;
            $accessUserColor = true; // Only DM can access user color
        }

        $accessFlags = [
            'access_work_area_module' => $accessWorkAreaModule,
            'access_build_team' => $accessBuildTeam,
            'access_discussion_session_setup' => $accessDiscussionSessionSetup,
            'access_banner_management' => $accessBannerManagement,
            'access_view_reports' => $accessViewReports,
            'access_user_color' => $accessUserColor,
        ];

        $topSponsors = User::whereNotNull('sponsor_id')
            ->where('created_at', '>=', now()->subDays(7))
            ->select('sponsor_id', DB::raw('count(*) as sponsor_count'), DB::raw('MIN(created_at) as first_sponsored_date'))
            ->groupBy('sponsor_id')
            ->having('sponsor_count', '>', 0)
            ->orderByDesc('sponsor_count')
            ->orderBy('first_sponsored_date')
            ->limit(3)
            ->get();

        $weeklyTopper = [];
        foreach ($topSponsors as $index => $topSponsor) {
            $sponsorUser = User::find($topSponsor->sponsor_id);
            if ($sponsorUser) {
                $weeklyTopper[] = [
                    'position' => $index + 1,
                    'id' => $sponsorUser->id,
                    'name' => $sponsorUser->name,
                    'distributor_id' => $sponsorUser->distributor_id,
                    'profile_image' => $sponsorUser->profile_image ? asset($sponsorUser->profile_image) : null,
                    'count' => $topSponsor->sponsor_count,
                ];
            }
        }

        $socialSettings = SocialMediaSetting::first();
        $facebookUrl = $socialSettings?->facebook_url;
        $instagramUrl = $socialSettings?->instagram_url;
        $threadsUrl = $socialSettings?->threads_url;
        $telegramUrl = $socialSettings?->telegram_url;

        // Find current or upcoming meeting within reminder window (15 mins before to reminder_after mins after)
        $meetingLink = null;
        $meetingStartTime = null;
        $meetingDuration = null;
        $now = Carbon::now('Asia/Kolkata');

        // Homepage meeting details must come only from Training Sessions (/admin/sessions),
        // never from Discussion Sessions (/admin/discussion-sessions).
        foreach ($sessions->where('session_type', 'training') as $session) {
            $sessionStart = \Carbon\Carbon::parse($session->from_time);
            $sessionEnd = \Carbon\Carbon::parse($session->to_time);
            $beforeTime = $sessionStart->copy()->subMinutes($setting->reminder_before);
            $afterTime = $sessionStart->copy()->addMinutes($setting->reminder_after);

            if (! $now->isBetween($beforeTime, $afterTime)) {
                continue;
            }

            // Show only the logged-in user's generated Zoom URL, as listed in
            // /admin/sessions/{id}/urls. Never fall back to the shared session URL.
            $userMeetingLink = SessionZoomRegistrant::query()
                ->where('session_id', $session->id)
                ->where('user_id', $user->id)
                ->value('join_url');

            if ($userMeetingLink) {
                $meetingLink = $userMeetingLink;
                $meetingStartTime = $sessionStart->toIso8601String();
                $meetingDuration = $sessionStart->diffInMinutes($sessionEnd);
                break;
            }
        }

        $timing = app(\App\Services\AppTimingService::class)->payload($user, $sessions, $setting);

        $responseData = [
            'status' => true,
            'message' => 'User profile fetched successfully',
            'data' => array_merge([
                'name' => $user->name,
                'distributor_id' => $user->distributor_id,
                'role' => $user->skillLevel?->name ?? null,
                'profile_image' => $user->profile_image ? asset($user->profile_image) : null,
                'color' => ucfirst((string) ($user->user_color ?? 'none')),
                'user_color' => $user->user_color ?? 'none',
                'upline_name' => $user->upline?->name ?? null,
                'upline_id' => $user->upline?->distributor_id ?? null,
                'upline_skill_level' => $user->upline?->skillLevel?->name ?? null,
                'upline_level' => $user->upline?->level?->name ?? null,
                'upline_color' => ucfirst((string) ($user->upline?->user_color ?? 'none')),
                'upline_user_color' => $user->upline?->user_color ?? 'none',
                'facebook_url' => $facebookUrl,
                'instagram_url' => $instagramUrl,
                'threads_url' => $threadsUrl,
                'telegram_url' => $telegramUrl,
                'emoji_id' => $user->emoji_id,
                'emoji' => $user->emoji?->emoji,
                'meeting_link' => $meetingLink,
                'meeting_start_time' => $meetingStartTime,
                'meeting_duration' => $meetingDuration,
                'session_time' => $timing['session_time'],
                'before_time' => $timing['before_time'],
            ], $accessFlags),
            'learning_mode' => $learning_mode_count,
            'learning_mode_count' => $learning_mode_count,
            'teaching_mode' => $teaching_mode_count,
            'teaching_mode_count' => $teaching_mode_count,
            'duplication_mode' => $duplication_mode_count,
            'duplication_mode_count' => $duplication_mode_count,
            'live_counts' => $live_counts,
            'experience_tracking' => $experienceTracking,
            'notifications' => $notifications,
            'weekly_topper' => $weeklyTopper,
            'social_media' => [
                'facebook_url' => $facebookUrl,
                'instagram_url' => $instagramUrl,
                'threads_url' => $threadsUrl,
                'telegram_url' => $telegramUrl,
            ],
            'zoom_meeting_link' => $zoomMeetingLinkVisible,
            'app_settings' => [
                'zoom_meeting_link' => $zoomMeetingLinkVisible,
                'app_name' => GeneralSetting::first()?->app_name ?? config('app.name'),
                'mobile_logo' => GeneralSetting::first()?->mobile_logo ? asset(GeneralSetting::first()->mobile_logo) : null,
                'prime_meeting_visible' => GeneralSetting::first()?->prime_meeting_visible ?? true,
                'user_prime_meetings_visible' => GeneralSetting::first()?->user_prime_meetings_visible ?? true,
                'morning_meetings_visible' => GeneralSetting::first()?->morning_meetings_visible ?? true,
            ],
        ];

        $responseData = array_merge($responseData, $accessFlags, $timing);

        return response()->json($responseData);
    }

    private function resolveGroupDirectorId(User $user): int
    {
        // If this user has their own members (they act as a director), use their own ID.
        // Otherwise, bubble up to their assigned director.
        $isOwnDirector = User::where('director_id', $user->id)->exists();
        return $isOwnDirector ? (int) $user->id : (int) ($user->director_id ?: $user->id);
    }

    private function countActiveDirectorGroupIncludingSelf(User $user): int
    {
        $groupDirectorId = $this->resolveGroupDirectorId($user);

        $count = User::query()
            ->where('director_id', $groupDirectorId)
            ->where('status', 'Active')
            ->count();

        $directorActive = User::query()
            ->where('id', $groupDirectorId)
            ->where('status', 'Active')
            ->exists();

        return $count + ($directorActive ? 1 : 0);
    }

    private function issueApiToken(User $user): string
    {
        $token = Str::random(60);
        $tokenHash = hash('sha256', $token);

        if (Schema::hasTable('user_api_tokens')) {
            $metadata = [];
            if (Schema::hasColumn('user_api_tokens', 'device_id')) {
                $deviceData = request()->validate(['device_id' => 'nullable|string|max:191', 'device_name' => 'nullable|string|max:191', 'device_platform' => 'nullable|in:android,ios']);
                $metadata = ['device_id' => $deviceData['device_id'] ?? null, 'device_name' => $deviceData['device_name'] ?? null, 'device_platform' => $deviceData['device_platform'] ?? null];
            }
            DB::table('user_api_tokens')->insert(array_merge($metadata, [
                'user_id' => $user->id,
                'token' => $tokenHash,
                'last_used_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            if (!empty($metadata['device_id'])) app(\App\Services\PushDeviceService::class)->useInstallation($user, $metadata['device_id']);

            return $token;
        }

        $user->forceFill([
            'api_token' => $tokenHash,
        ])->save();

        return $token;
    }

    private function revokeCurrentApiToken(Request $request, User $user): void
    {
        $tokenHash = (string) $request->attributes->get('api_token_hash', '');
        $source = (string) $request->attributes->get('api_token_source', '');

        if ($tokenHash === '') {
            return;
        }

        if ($source === 'table' && Schema::hasTable('user_api_tokens')) {
            $current = DB::table('user_api_tokens')->where('user_id', $user->id)->where('token', $tokenHash)->first();
            if (!empty($current->device_id)) {
                app(\App\Services\PushDeviceService::class)->unregister($user, $current->device_id);
                $revoked = DB::table('user_api_tokens')->where('user_id', $user->id)->where('device_id', $current->device_id)->pluck('token')->all();
                DB::table('user_api_tokens')->where('user_id', $user->id)->where('device_id', $current->device_id)->delete();
                if (in_array((string) $user->api_token, $revoked, true)) $user->forceFill(['api_token' => null])->save();
            } else {
                DB::table('user_api_tokens')->where('user_id', $user->id)->where('token', $tokenHash)->delete();
                if ((string) $user->api_token === $tokenHash) $user->forceFill(['api_token' => null])->save();
            }
            return;
        }

        if ((string) $user->api_token === $tokenHash) {
            $user->forceFill([
                'api_token' => null,
            ])->save();
        }
    }

    private function excludedRoleNames(): array
    {
        return [
            'admin',
            'learning mode',
            'leraning mode',
            'training mode',
            'traning mode',
        ];
    }

    private function shouldExcludeRoleName(?string $name): bool
    {
        $normalized = strtolower(trim((string) $name));

        if ($normalized === 'admin') {
            return true;
        }

        foreach (array_slice($this->excludedRoleNames(), 1) as $excludedName) {
            if (str_contains($normalized, $excludedName)) {
                return true;
            }
        }

        return false;
    }

    private function applyExcludedRoleNameConditions($query): void
    {
        foreach (array_slice($this->excludedRoleNames(), 1) as $index => $excludedName) {
            if ($index === 0) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%' . $excludedName . '%']);
                continue;
            }

            $query->orWhereRaw('LOWER(name) LIKE ?', ['%' . $excludedName . '%']);
        }
    }

    private function excludeHomepageRolesFromUsers($query)
    {
        return $query->whereDoesntHave('roles', function ($roleQuery) {
            $this->applyExcludedRoleNameConditions($roleQuery);
        });
    }

    private function homepageRoleName(?string $name): ?string
    {
        if (is_null($name) || empty(trim($name))) {
            return null; // Return null if no role assigned
        }

        $normalized = strtolower(trim($name));
        if ($normalized === 'admin') {
            return null; // Hide admin role
        }

        return $name;
    }

    public function toggleStatus(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $team = app(\App\Services\UserStatusService::class)->toggle((int) $request->user_id);

        return response()->json([
            'status' => true,
            'message' => 'Team status updated successfully',
            'data' => [
                'team_id' => $team->id,
                'status' => $team->status
            ]
        ]);
    }

    public function upcomingSessions(Request $request, ZoomSessionService $zoomSessionService)
    {
        $user = $request->user();
        $today = Carbon::now('Asia/Kolkata');

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        if (empty($user->email) && !SessionSchedule::query()->where('session_type', 'discussion')->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'Your account must have an email address to receive a Zoom join link.'
            ], 422);
        }

        try {
            $sessions = SessionSchedule::query()
                ->get()
                ->filter(fn($session) => $zoomSessionService->occursOnDate($session, $today))
                ->values()
                ->map(function ($session) use ($user, $today, $zoomSessionService) {

                    $attendance = Attendance::where('user_id', $user->id)
                        ->where('session', $session->id)
                        ->where('date', $today->toDateString())
                        ->first();

                    $joinUrl = null;

                    if ($session->isDiscussionSession()) {
                        $joinUrl = $session->zoom_link;
                    } elseif ($session->zoom_meeting_id && !empty($user->email)) {
                        $joinUrl = $zoomSessionService->getJoinLinkForUser($session, $user);
                    }

                    return [
                        'session_id' => $session->id,
                        'session_name' => $session->session_name,
                        'session_type' => $session->session_type,
                        'start_time' => $session->from_time,
                        'end_time' => $session->to_time,
                        'zoom_link' => $joinUrl,

                        'attendance_status' => $attendance->status ?? 'Absent',

                        'can_join' => (bool) $joinUrl,
                        'can_complete' => $session->isTrainingSession() && $attendance && $attendance->status == 'Joined',
                    ];
                });
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'status' => true,
            'data' => $sessions
        ]);
    }

    public function sessionAttendanceCounts(Request $request, ZoomSessionService $zoomSessionService)
    {
        $timezone = 'Asia/Kolkata';
        $today = Carbon::now($timezone);
        $data = $this->currentDayZoomSessionCounts($today, $zoomSessionService)->values();

        return response()->json([
            'status' => true,
            'server_time' => $today->toDateTimeString(),
            'current_date' => $today->format('d M Y'),
            'sessions' => $data,
        ]);
    }

    private function currentDayZoomSessionCounts(Carbon $today, ZoomSessionService $zoomSessionService)
    {
        $todayDate = $today->toDateString();

        $sessions = SessionSchedule::query()
            ->where('status', 1)
            ->whereNotNull('zoom_meeting_id')
            ->get()
            ->filter(fn(SessionSchedule $session) => $zoomSessionService->occursOnDate($session, $today))
            ->values();

        $counts = Attendance::query()
            ->selectRaw('session, status, COUNT(*) as total')
            ->whereDate('date', $todayDate)
            ->whereIn('status', ['Full', 'Half'])
            ->whereIn('session', $sessions->pluck('id')->all())
            ->groupBy('session', 'status')
            ->get()
            ->groupBy('session');

        return $sessions->map(function (SessionSchedule $session) use ($counts, $today, $zoomSessionService) {
            $sessionCounts = collect($counts->get($session->id, []));
            $fullCount = (int) optional($sessionCounts->firstWhere('status', 'Full'))->total;
            $halfCount = (int) optional($sessionCounts->firstWhere('status', 'Half'))->total;
            $sessionTime = $zoomSessionService->occurrenceStartForDate($session, $today);

            return [
                'session_id' => $session->id,
                'session_name' => $session->session_name,
                'session_time' => $sessionTime->format('h:i A'),
                'full_count' => $fullCount,
                'half_count' => $halfCount,
                'total_present' => $fullCount + $halfCount,
            ];
        });
    }

    public function updateUserColor(Request $request)
    {
        $payload = $request->validate([
            'user_id' => 'required|exists:users,id',
            'color' => 'required|in:none,red,green,None,Red,Green',
        ]);

        $user = User::query()->findOrFail($payload['user_id']);
        $normalizedColor = strtolower($payload['color']);

        $user->forceFill([
            'user_color' => $normalizedColor,
        ])->save();

        return response()->json([
            'status' => true,
            'message' => 'User color updated successfully',
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'color' => ucfirst($normalizedColor),
            ],
        ]);
    }

    public function getUserColorList(Request $request)
    {
        $user = $request->user();
        $query = User::query()
            ->with('skillLevel:id,name,code')
            ->select('id', 'name', 'email', 'phone', 'mobile_no', 'user_color', 'status', 'skill_level_id');

        // Include every level below the logged-in user in the same flat list.
        $query->whereIn('id', $this->userColorListAudienceIds($user));

        // Filter by status = Active
        $query->where('status', 'Active');

        // Search by name or email
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhere('mobile_no', 'LIKE', "%{$search}%");
            });
        }

        // Filter by color
        if ($request->has('color') && $request->color) {
            $query->where('user_color', strtolower($request->color));
        }

        $requestedSkillLevels = $request->input('skill_level', $request->input('skill_levels'));
        if (!empty($requestedSkillLevels)) {
            $skillLevels = array_filter(array_map(
                fn ($value) => strtoupper(trim((string) $value)),
                (array) $requestedSkillLevels
            ));

            $allowedSkillLevels = ['LM', 'TM', 'DM'];
            $skillLevels = array_values(array_intersect($skillLevels, $allowedSkillLevels));

            if (!empty($skillLevels)) {
                $query->whereHas('skillLevel', fn ($builder) => $builder->whereIn('code', $skillLevels));
            }
        }

        $users = $query->orderBy('name')->get();

        // Use skill_level_id to determine edit permission (same as /api/team)
        // 1 = LM (Learning Mode) - no edit, 2 = TM (Teaching Mode) - no edit, 3 = DM (Duplication Mode) - can edit
        $skillLevelId = (int) ($user->skill_level_id ?? 0);
        $edit = true;  // Default: can edit
        
        if ($skillLevelId === 1 || $skillLevelId === 2) {
            // LM (1) and TM (2) cannot edit colors
            $edit = false;
        }

        $data = $users->map(fn($listedUser) => [
            'user_id' => $listedUser->id,
            'name' => $listedUser->name,
            'email' => $listedUser->email,
            'phone' => $listedUser->phone,
            'mobile_no' => $listedUser->mobile_no,
            'color' => $listedUser->user_color ?? 'none',
            'status' => $listedUser->status,
            'skill_level' => $listedUser->skillLevel?->code,
            'skill_level_name' => $listedUser->skillLevel?->name,
            'edit' => $edit,
        ])->all();

        return response()->json([
            'status' => true,
            'message' => 'User color list retrieved successfully',
            'total' => count($data),
            'data' => $data,
        ]);
    }

    private function userColorListAudienceIds(User $user): array
    {
        $seen = [(int) $user->id => true];
        $frontier = [(int) $user->id];

        while ($frontier) {
            $next = [];
            foreach (array_chunk($frontier, 1000) as $parentIds) {
                $childIds = User::query()->whereIn('upline_id', $parentIds)->pluck('id');
                foreach ($childIds as $childId) {
                    $childId = (int) $childId;
                    if (isset($seen[$childId])) {
                        continue;
                    }
                    $seen[$childId] = true;
                    $next[] = $childId;
                }
            }
            $frontier = $next;
        }

        return array_keys($seen);
    }

    public function userStatus(Request $request)
    {
        $payload = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = app(\App\Services\UserStatusService::class)->toggle((int) $payload['user_id']);

        return response()->json([
            'status' => true,
            'message' => 'user status updated successfully',
            'data' => [
                'user_id' => $user->id,
                'status' => $user->status,
            ],
        ]);
    }

    public function joinSession(Request $request, ZoomSessionService $zoomSessionService)
    {
        $user = $request->user();

        $request->validate([
            'session_id' => 'required|exists:sessions_schedule,id'
        ]);

        $session = SessionSchedule::findOrFail($request->session_id);

        if ($session->isDiscussionSession()) {
            if (!$session->zoom_link) {
                return response()->json([
                    'status' => false,
                    'message' => 'Zoom link is not configured for this discussion session.'
                ], 422);
            }

            SessionAttendanceLog::create([
                'session_id' => $session->id,
                'user_id' => $user->id,
                'event_type' => 'join',
                'occurred_at' => now(),
                'join_url' => $session->zoom_link,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Discussion session link fetched successfully.',
                'zoom_link' => $session->zoom_link,
            ]);
        }

        if (!$user || empty($user->email)) {
            return response()->json([
                'status' => false,
                'message' => 'A valid user email is required to join this Zoom session.'
            ], 422);
        }

        try {
            $joinUrl = $zoomSessionService->getJoinLinkForUser($session, $user);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        SessionAttendanceLog::create([
            'session_id' => $session->id,
            'user_id' => $user->id,
            'event_type' => 'join',
            'occurred_at' => now(),
            'join_url' => $joinUrl,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Zoom link generated successfully. Check-in and check-out events are synced from Zoom participant data after the meeting.',
            'zoom_link' => $joinUrl,
        ]);
    }

    public function completeSession(Request $request)
    {
        return response()->json([
            'status' => true,
            'message' => 'Check-in and check-out events are synced from Zoom participant data after the meeting.',
        ]);
    }

    public function attendanceCheckpoints(Request $request, \App\Services\SessionCheckpointService $service)
    {
        $now = \Carbon\CarbonImmutable::now('Asia/Kolkata');
        return response()->json(['status'=>true,'timezone'=>'Asia/Kolkata','data'=>$service->eligible($request->user(),$now)->map(fn($session)=>$service->state($request->user(),$session,$now))->values()]);
    }

    public function recordAttendanceCheckpoint(Request $request, \App\Models\PrimeMeeting $primeMeeting, \App\Services\SessionCheckpointService $service)
    {
        $data=$request->validate(['checkpoint_time'=>'required|date_format:H:i']);
        return response()->json(['status'=>true,'message'=>'Attendance checkpoint recorded.','data'=>$service->record($request->user(),$primeMeeting,$data['checkpoint_time'],\Carbon\CarbonImmutable::now('Asia/Kolkata'))]);
    }

    public function dangerZone(Request $request)
    {
        $today = Carbon::now('Asia/Kolkata')->startOfDay();
        $monthStart = $today->copy()->startOfMonth();

        // Use checkpoint completion rather than legacy Zoom Full/Half rows.
        // Repeated clicks are cumulative snapshots, so take the maximum for
        // each calendar day and count at most one equivalent day per date.
        $attendedDaysByUser = SessionAttendanceCheckpoint::query()
            ->whereBetween('occurrence_date', [$monthStart->toDateString(), $today->toDateString()])
            ->where('clicked_at', '<=', Carbon::now('Asia/Kolkata'))
            ->select('user_id', 'occurrence_date', DB::raw('MAX(percentage) as completion'))
            ->groupBy('user_id', 'occurrence_date')
            ->get()
            ->groupBy('user_id')
            ->map(fn ($days) => round($days->sum(fn ($day) => min(100, max(0, (int) $day->completion))) / 100, 2));

        $dangerUsers = [];
        $loggedInUser = $request->user();
        $users = User::with(['level', 'roles', 'director', 'upline'])
            ->where('status', 'Active')
            ->where(function ($query) use ($loggedInUser) {
                $query->where('director_id', $loggedInUser->id)
                    ->orWhere('star_level_id', $loggedInUser->id);
            })
            ->get();

        foreach ($users as $user) {
            $attendedDaysCount = $attendedDaysByUser[$user->id] ?? 0;

            if ($attendedDaysCount < 2) {
                $dangerUsers[] = [
                    'name' => $user->name,
                    'level' => optional($user->level)->name,
                    'star' => optional($user->roles)->name,
                    'director' => optional($user->director)->name,
                    'upline' => optional($user->upline)->name,
                    'attended_days_in_month' => $attendedDaysCount,
                ];
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Danger zone users fetched successfully',
            'count' => count($dangerUsers),
            'data' => $dangerUsers,
        ]);
    }

    public function sendOtpEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $request->email)->firstOrFail();
        $otp = $this->generatePasswordResetOtp();

        $user->otp = $otp;
        $user->otp_expire_at = now()->addMinutes(10);
        $user->save();

        try {
            $this->sendPasswordResetOtpMail($user, $user->email, $otp);
        } catch (\Throwable $exception) {
            $user->forceFill([
                'otp' => null,
                'otp_expire_at' => null,
            ])->save();

            throw $exception;
        }

        return response()->json([
            'status' => true,
            'message' => 'OTP sent successfully to email.',
            'data' => [
                'email' => $user->email,
                'expires_in_minutes' => 10,
            ],
        ]);
    }

    public function sendOtpMobile(Request $request)
    {
        $payload = $request->validate([
            'mobile_number' => ['required', 'digits:10'],
        ]);

        $mobileNumber = $payload['mobile_number'];
        $response = response()->json([
            'status' => true,
            'message' => 'If this number is registered with this app, you will get an SMS.',
        ]);

        $rateLimitKey = 'mobile-password-reset:' . hash('sha256', $mobileNumber . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            return $response;
        }

        RateLimiter::hit($rateLimitKey, 600);

        $user = User::query()
            ->where('phone', $mobileNumber)
            ->orWhere('mobile_no', $mobileNumber)
            ->first();

        if (!$user) {
            return $response;
        }

        $otp = config('services.sms.test') ? (string) config('services.sms.test_otp') : $this->generatePasswordResetOtp();
        $user->forceFill([
            'otp' => $otp,
            'otp_expire_at' => now()->addMinutes(10),
        ])->save();

        if (!config('services.sms.test')) {
            // The provider integration will be added once SMS API credentials are supplied.
            // Keep this branch response-identical until then to avoid phone-number enumeration.
            logger()->warning('SMS OTP provider is not configured.', ['user_id' => $user->id]);
        }

        return $response;
    }

    public function verifyOtpEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required',
        ]);

        $user = User::where('email', $request->email)->firstOrFail();

        if ((string) $user->otp !== (string) $request->otp) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid OTP'
            ], 400);
        }

        if (now()->gt($user->otp_expire_at)) {
            return response()->json([
                'status' => false,
                'message' => 'OTP expired'
            ], 400);
        }

        return response()->json([
            'status' => true,
            'message' => 'OTP verified'
        ]);
    }

    public function verifyOtpMobile(Request $request)
    {
        $data = $request->validate(['mobile_number' => ['required', 'digits:10'], 'otp' => ['required']]);
        $user = User::query()->where('phone', $data['mobile_number'])->orWhere('mobile_no', $data['mobile_number'])->first();
        if (! $user || (string) $user->otp !== (string) $data['otp']) return response()->json(['status' => false, 'message' => 'Invalid OTP'], 400);
        if (! $user->otp_expire_at || now()->gt($user->otp_expire_at)) return response()->json(['status' => false, 'message' => 'OTP expired'], 400);
        return response()->json(['status' => true, 'message' => 'OTP verified']);
    }

    public function resetPasswordEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required',
            'password' => 'required|min:6',
        ]);

        $user = User::where('email', $request->email)->firstOrFail();

        if ((string) $user->otp !== (string) $request->otp) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid request'
            ], 400);
        }

        if (now()->gt($user->otp_expire_at)) {
            return response()->json([
                'status' => false,
                'message' => 'OTP expired'
            ], 400);
        }

        $user->password = bcrypt($request->password);
        $user->show_password = $request->password;
        $user->otp = null;
        $user->otp_expire_at = null;
        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Password reset successful'
        ]);
    }

    public function resetPasswordMobile(Request $request)
    {
        $data = $request->validate(['mobile_number' => ['required', 'digits:10'], 'otp' => ['required'], 'password' => ['required', 'min:6']]);
        $user = User::query()->where('phone', $data['mobile_number'])->orWhere('mobile_no', $data['mobile_number'])->first();
        if (! $user || (string) $user->otp !== (string) $data['otp']) return response()->json(['status' => false, 'message' => 'Invalid request'], 400);
        if (! $user->otp_expire_at || now()->gt($user->otp_expire_at)) return response()->json(['status' => false, 'message' => 'OTP expired'], 400);
        $user->forceFill(['password' => bcrypt($data['password']), 'show_password' => $data['password'], 'otp' => null, 'otp_expire_at' => null])->save();
        return response()->json(['status' => true, 'message' => 'Password reset successful']);
    }

    private function generatePasswordResetOtp(): string
    {
        return str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function sendPasswordResetOtpMail(User $user, string $recipientEmail, string $otp): void
    {
        Mail::send('emails.password-reset-otp', [
            'userName' => $user->name ?: $user->distributor_id ?: 'User',
            'otp' => $otp,
            'expiresInMinutes' => 10,
            'appName' => config('app.name', 'Alpha'),
        ], function ($message) use ($recipientEmail) {
            $message->to($recipientEmail)
                ->subject('Password Reset OTP');
        });
    }

    private function discussionSessionAudienceIds(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $audienceIds = [(int) $user->id];
        $frontier = [(int) $user->id];

        while (!empty($frontier)) {
            $descendants = User::query()
                ->where(function ($query) use ($frontier) {
                    $query->whereIn('director_id', $frontier)
                        ->orWhereIn('upline_id', $frontier);
                })
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->values()
                ->all();

            $frontier = [];

            foreach ($descendants as $descendantId) {
                if (in_array($descendantId, $audienceIds, true)) {
                    continue;
                }

                $audienceIds[] = $descendantId;
                $frontier[] = $descendantId;
            }
        }

        return $audienceIds;
    }

    public function sendNotificationToAll($title, $message)
    {
        $users = User::pluck('id');

        foreach ($users as $userId) {
            Notification::create([
                'user_id' => $userId,
                'title' => $title,
                'message' => $message
            ]);
        }
    }

    public function sessionReminder()
    {
        $user = request()->user();
        $audienceIds = $this->discussionSessionAudienceIds($user);
        $now = Carbon::now('Asia/Kolkata');

        $setting = SessionSetting::first();
        $sessions = SessionSchedule::query()
            ->where(function ($query) use ($user) {
                // Discussion sessions: only for assigned users or creators
                $query->where(function ($q) use ($user) {
                    $q->where('session_type', 'discussion')
                        ->where(function ($inner) use ($user) {
                            $inner->whereJsonContains('selected_user_ids', $user->id)
                                ->orWhere('created_by', $user->id);
                        });
                })
                // Training/other sessions: show to assigned users or creators
                ->orWhere(function ($q) use ($user) {
                    $q->where('session_type', '!=', 'discussion')
                        ->where(function ($inner) use ($user) {
                            $inner->whereJsonContains('selected_user_ids', $user->id)
                                ->orWhere('created_by', $user->id);
                        });
                })
                // Also show training sessions that don't have explicit selection (general sessions)
                ->orWhere(function ($q) use ($user) {
                    $q->where('session_type', '!=', 'discussion')
                        ->whereNull('selected_user_ids');
                });
            })
            ->orderBy('from_time', 'desc')
            ->get();
        $data = [];

        foreach ($sessions as $session) {
            if (!in_array($now->format('l'), $session->day ?? [], true)) {
                continue;
            }

            $sessionTime = Carbon::parse($now->toDateString() . ' ' . $session->from_time, 'Asia/Kolkata');

            $beforeTime  = $sessionTime->copy()->subMinutes($setting->reminder_before);
            $afterTime   = $sessionTime->copy()->addMinutes($setting->reminder_after);
            $afterTime2  = $sessionTime->copy()->addMinutes($setting->reminder_after2);

            $isJoinEnabled = $now->between($beforeTime, $afterTime2);

            if ($now->lt($sessionTime)) {
                $reminderTime = $beforeTime;
                $type = 'before';
            } elseif ($now->between($sessionTime, $afterTime)) {
                $reminderTime = $afterTime;
                $type = 'live';
            } elseif ($now->between($afterTime, $afterTime2)) {
                $reminderTime = $afterTime2;
                $type = 'running';
            } else {
                $reminderTime = null;
                $type = 'expired';
            }

            $joinUrl = null;
            if ($session->isDiscussionSession()) {
                $joinUrl = $session->zoom_link;
            } elseif ($session->zoom_meeting_id && !empty($user->email)) {
                $joinUrl = app(ZoomSessionService::class)->getJoinLinkForUser($session, $user);
            }

            $data[] = [
                'session_id'     => $session->id,
                'session_name'   => $session->session_name,
                'session_time'   => $sessionTime->format('h:i A'),
                'before_time'    => $beforeTime->format('h:i A'),
                'after_time'     => $afterTime->format('h:i A'),
                'after_time2'    => $afterTime2->format('h:i A'),
                'current_time'   => $now->format('h:i A'),
                'reminder_time'  => $reminderTime ? $reminderTime->format('h:i A') : null,
                'join_enabled'   => $isJoinEnabled,
                'zoom_link'      => $joinUrl,
            ];
        }

        return response()->json([
            'status' => true,
            'server_time' => $now->toDateTimeString(),
            'current_date' => $now->format('d M Y'),
            'sessions' => $data
        ]);
    }

    public function sendNotification($title, $message, $session_id)
    {
        $exists = Notification::where('title', $title)
            ->where('session_id', $session_id)
            ->whereDate('created_at', today())
            ->exists();

        if ($exists) return;

        User::chunk(100, function ($users) use ($title, $message, $session_id) {
            foreach ($users as $u) {
                Notification::create([
                    'user_id' => $u->id,
                    'title' => $title,
                    'message' => $message,
                    'session_id' => $session_id
                ]);
            }
        });
    }

    /**
     * Persist one notification for one session occurrence and one user.
     * A polling request can run repeatedly, so the unique event key is the
     * idempotency boundary rather than the time the request reached the API.
     */
    public function sessionNotification(Request $request, ZoomSessionService $zoomSessionService)
    {
        $authUser = $request->user();

        if (!$authUser) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        $deliveryWindow = app(\App\Services\NotificationDeliveryWindow::class);
        $now = \Carbon\Carbon::now('Asia/Kolkata');
        try {
            $sessionNotificationMeta = app(\App\Services\SessionNotificationService::class)->refresh($authUser, $zoomSessionService);
        } catch (RuntimeException $exception) {
            return response()->json(['status'=>false,'message'=>$exception->getMessage()],422);
        }

        // Deliver only post-rollout events from the current IST date; retain older rows.
        $dbNotifications = $deliveryWindow->legacy($authUser)
            ->latest('id')
            ->get();

        $notifications = $dbNotifications->map(function (Notification $notification) use ($sessionNotificationMeta) {
            $eventAt = $notification->event_at ?: $notification->created_at;
            $eventAt = $eventAt->copy()->timezone('Asia/Kolkata');

            return array_merge([
                'id' => $notification->id,
                'notification_key' => 'legacy:'.$notification->id,
                'source' => 'legacy',
                'title' => $notification->title,
                'message' => $notification->message,
                'type' => 'system',
                // Both formats are supplied for existing mobile clients and
                // for clients that parse an ISO-8601 server timestamp.
                'event_at' => $eventAt->toIso8601String(),
                'event_time' => $eventAt->format('d M Y h:i A'),
                'time' => $eventAt->format('d M Y h:i A'),
            ], $sessionNotificationMeta[$notification->id] ?? []);
        })->values();

        if ($dbNotifications->isNotEmpty()) {
            Notification::whereKey($dbNotifications->pluck('id'))
                ->whereNull('delivered_at')
                ->update(['delivered_at' => $now]);
        }

        $notifications = $notifications
            ->concat(app(\App\Services\MobileNotificationService::class)->forSessionFeed($authUser))
            ->sortByDesc(fn ($item) => strtotime($item['event_at']))->values();

        return response()->json([
            'status' => true,
            'current_time' => $now->format('d M Y h:i A'),
            'notifications' => $notifications,
        ]);
    }

    public function storeMorningMeeting(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        // Check if user is a Director level OR Duplication Mode (skill_level_id = 3)
        $allowedLevels = [
            'bronze director',
            'silver director',
            'gold director',
            'star director',
            'diamond director',
            'crown director'
        ];

        $userLevel = strtolower(trim($user->level?->name ?? ''));
        $isDirector = in_array($userLevel, $allowedLevels, true);
        $isDuplicationMode = (int) ($user->skill_level_id ?? 0) === 3;

        if (!$isDirector && !$isDuplicationMode) {
            return response()->json([
                'status' => false,
                'message' => 'You do not have permission to manage the Special Meeting link.',
            ], 403);
        }

        $request->validate([
            'meeting_link' => 'required|url|max:255',
            'meeting_time' => 'required|date_format:H:i',
        ]);

        $meeting = MorningMeeting::create([
            'meeting_link' => $request->meeting_link,
            'meeting_time' => $request->meeting_time,
            'created_by' => $user->id,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Special Meeting Link saved successfully.',
            'data' => [
                'id' => $meeting->id,
                'meeting_link' => $meeting->meeting_link,
                'meeting_time' => $meeting->meeting_time,
                'created_by' => $meeting->created_by,
                'created_at' => $meeting->created_at->toDateTimeString(),
            ]
        ]);
    }

    public function getMorningMeeting(Request $request)
    {
        if (! (GeneralSetting::first()->morning_meetings_visible ?? true)) {
            return response()->json(['status' => true, 'message' => 'Morning meetings are currently hidden.', 'data' => null]);
        }
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        // Get meetings created by current user or by the current user's upline
        $meeting = MorningMeeting::whereNotNull('created_by')  // Must have a creator
            ->where('status', true)
            ->where(function ($query) use ($user) {
                $query->where('created_by', $user->id)  // User's own meeting
                      ->orWhere('created_by', $user->upline_id);  // User's upline's meeting
            })
            ->with('creator')
            ->latest('id')
            ->first();

        return response()->json([
            'status' => true,
            'message' => 'Latest Special Meeting Link fetched successfully.',
            'data' => $meeting ? [
                'id' => $meeting->id,
                'meeting_link' => $meeting->meeting_link,
                'meeting_time' => $meeting->meeting_time,
                'created_by' => $meeting->created_by,
                'created_at' => $meeting->created_at->toDateTimeString(),
            ] : null
        ]);
    }

    public function appBranding()
    {
        $setting = GeneralSetting::first();
        return response()->json(['status' => true, 'data' => ['app_name' => $setting?->app_name ?? config('app.name'), 'admin_logo' => $setting?->logo ? asset($setting->logo) : null, 'mobile_logo' => $setting?->mobile_logo ? asset($setting->mobile_logo) : null, 'favicon' => $setting?->favicon ? asset($setting->favicon) : null]]);
    }

    public function dayReminders()
    {
        $day = now('Asia/Kolkata')->format('l');
        $reminder = \App\Models\DayReminder::query()
            ->where('day_of_week', $day)
            ->first();

        return response()->json([
            'status' => true,
            'message' => 'Today\'s day reminder fetched successfully',
            'data' => [[
                'day' => $day,
                'image' => $reminder?->image
                    ? asset($reminder->image)
                    : null,
            ]],
        ]);
    }

    public function catalogGallery(Request $request)
    {
        $query = CatalogGallery::query()
            ->where('status', 'Active')
            ->latest('id');

        if ($request->filled('search')) {
            $query->where(function ($builder) use ($request) {
                $builder->where('title', 'LIKE', '%' . $request->search . '%');
            });
        }

        $galleries = $query->get();

        return response()->json([
            'status' => true,
            'message' => 'Catalog gallery list fetched successfully',
            'total' => $galleries->count(),
            'data' => $galleries->map(fn($item) => $this->transformCatalogGallery($item)),
        ]);
    }

    public function catalogGalleryView($id)
    {
        $gallery = CatalogGallery::where('id', $id)
            ->where('status', 'Active')
            ->first();

        if (!$gallery) {
            return response()->json([
                'status' => false,
                'message' => 'Catalog gallery not found'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Catalog gallery fetched successfully',
            'data' => $this->transformCatalogGallery($gallery),
        ]);
    }

    private function transformCatalogGallery($item): array
    {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'image' => $item->image ? asset($item->image) : null,
            'status' => $item->status,
            'created_at' => $item->created_at?->format('d-m-Y h:i A'),
        ];
    }
}

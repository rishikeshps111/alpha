<?php

namespace App\Http\Controllers\FollowUp;

use App\Http\Controllers\Controller;
use App\Models\FollowUpHr;
use App\Models\FollowUpHrAssignment;
use App\Models\FollowUpProgramCompletion;
use App\Models\User;
use App\Services\FollowUpDownlineTree;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class HrPortalController extends Controller
{
    public function login()
    {
        return Auth::guard('follow_up_hr')->check()
            ? redirect()->route('follow-up.hr.check-now')
            : view('follow-up.hr.login');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate([
            'distributor_id' => ['required', 'string', 'max:255'],
            'passcode' => ['required', 'string', 'max:255'],
        ]);
        $key = 'follow-up-hr-login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['distributor_id' => 'Too many attempts. Try again later.']);
        }
        $hr = FollowUpHr::query()->where('passcode_hash', FollowUpHr::passcodeHash($data['passcode']))
            ->whereHas('user', fn ($query) => $query->where('distributor_id', $data['distributor_id']))
            ->whereHas('followUpAdmin')->first();
        if (! $hr) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['distributor_id' => 'Invalid distributor ID or passcode.']);
        }
        RateLimiter::clear($key);
        Auth::guard('follow_up_hr')->login($hr);
        $request->session()->forget('follow_up_hr_impersonator');
        $request->session()->regenerate();

        return redirect()->route('follow-up.hr.check-now');
    }

    public function logout(Request $request)
    {
        Auth::guard('follow_up_hr')->logout();
        $request->session()->forget('follow_up_hr_impersonator');
        $request->session()->regenerate();

        return redirect()->route('follow-up.hr.login');
    }

    public function returnToAdmin(Request $request)
    {
        $hr = Auth::guard('follow_up_hr')->user();
        $admin = Auth::guard('follow_up_admin')->user();
        abort_unless($admin && $hr->follow_up_admin_id === $admin->id
            && (int) $request->session()->get('follow_up_hr_impersonator') === $admin->id, 403);

        Auth::guard('follow_up_hr')->logout();
        $request->session()->forget('follow_up_hr_impersonator');
        $request->session()->regenerate();

        return redirect()->route('follow-up.hrs.index');
    }

    public function checkNow(Request $request)
    {
        $completions = FollowUpProgramCompletion::query()->with(['enrollment.assignment.user', 'enrollment.completions'])
            ->whereHas('enrollment.assignment', fn ($query) => $query
                ->where('follow_up_hr_id', Auth::guard('follow_up_hr')->id()))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('follow_up_program_completions as later_completion')
                ->whereColumn('later_completion.follow_up_program_enrollment_id', 'follow_up_program_completions.follow_up_program_enrollment_id')
                ->whereColumn('later_completion.day', '>', 'follow_up_program_completions.day'))
            ->orderByDesc('created_at')->orderByDesc('id')->cursorPaginate(20);
        $rows = $completions->getCollection()->map(function (FollowUpProgramCompletion $completion): array {
            $previous = $completion->day > 1
                ? $completion->enrollment->completions->firstWhere('day', $completion->day - 1) : null;
            $gap = $previous ? max(0, (int) $previous->created_at->copy()->timezone(config('app.timezone'))
                ->startOfDay()->diffInDays($completion->created_at->copy()->timezone(config('app.timezone'))
                    ->startOfDay(), false)) : 0;

            return ['completion' => $completion, 'user' => $completion->enrollment->assignment->user,
                'gap' => $gap];
        });
        $nextCursor = $completions->nextCursor()?->encode();

        if ($request->ajax()) {
            return response()->json(['html' => view('follow-up.hr.partials.check-now-rows', compact('rows'))->render(),
                'next_cursor' => $nextCursor]);
        }

        return view('follow-up.hr.check-now', compact('rows', 'nextCursor'));
    }

    public function saveCheckNowMark(Request $request, FollowUpProgramCompletion $completion)
    {
        abort_unless(FollowUpProgramCompletion::query()->whereKey($completion->id)
            ->whereHas('enrollment.assignment', fn ($query) => $query
                ->where('follow_up_hr_id', Auth::guard('follow_up_hr')->id()))->exists(), 404);
        $data = $request->validate(['mark' => ['present', 'nullable', 'integer', 'between:0,100']]);
        $completion->update(['mark' => $data['mark'] ?? null]);

        return response()->json(['mark' => $completion->mark]);
    }

    public function editLinks()
    {
        return view('follow-up.hr.edit', ['hr' => Auth::guard('follow_up_hr')->user()]);
    }

    public function updateLinks(Request $request)
    {
        $data = $request->validate([
            'super_group_link' => ['nullable', 'url', 'max:2048'],
            'grade_group_link' => ['nullable', 'url', 'max:2048'],
            'pr_group_link' => ['nullable', 'url', 'max:2048'],
            'prime_meeting_link' => ['nullable', 'url', 'max:2048'],
        ]);
        Auth::guard('follow_up_hr')->user()->update([
            'super_group_link' => $data['super_group_link'] ?? null,
            'grade_group_link' => $data['grade_group_link'] ?? null,
            'pr_group_link' => $data['pr_group_link'] ?? null,
            'prime_meeting_link' => $data['prime_meeting_link'] ?? null,
        ]);

        return redirect()->route('follow-up.hr.edit')->with('success', 'Group links saved.');
    }

    public function index()
    {
        $assignments = FollowUpHrAssignment::query()->with('user')
            ->where('follow_up_hr_id', Auth::guard('follow_up_hr')->id())->latest('id')->get();

        return view('follow-up.hr.create-new-id', compact('assignments'));
    }

    public function searchUsers(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $hr = Auth::guard('follow_up_hr')->user();
        $tree = app(FollowUpDownlineTree::class)->descendants((int) $hr->user_id);
        $users = $this->eligibleAssignmentUsers($tree)
            ->when($term !== '', fn ($query) => $query->where('name', 'like', '%'.$term.'%'))
            ->get(['id', 'name', 'phone', 'distributor_id']);

        return response()->json(['results' => $users->map(function (User $user) use ($tree) {
            $path = [];
            $id = $user->id;
            while (isset($tree[$id])) {
                array_unshift($path, $tree[$id]['name']);
                $id = $tree[$id]['upline_id'];
            }
            return [
                'id' => $user->id, 'text' => $user->name,
                'name' => $user->name, 'phone' => $user->phone, 'distributor_id' => $user->distributor_id,
                'sort_path' => implode(' › ', $path),
            ];
        })->sortBy('sort_path')->values()->map(function (array $user) {
            unset($user['sort_path']);
            return $user;
        })->all()]);
    }

    public function store(Request $request)
    {
        $passcode = $request->validate(['passcode' => ['required', 'string', 'max:255']])['passcode'];
        $userId = $this->validatedUserId($request);
        try {
            FollowUpHrAssignment::create(['follow_up_hr_id' => Auth::guard('follow_up_hr')->id(), 'user_id' => $userId,
                'passcode' => $passcode]);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['user_id' => 'This user is already in your list.']);
        }

        return redirect()->route('follow-up.hr.create-new-id.index')->with('success', 'ID added.');
    }

    public function show(FollowUpHrAssignment $assignment)
    {
        $this->authorizeAssignment($assignment);
        $assignment->load('user');

        return response()->json(['data' => [
            'id' => $assignment->id, 'user_id' => $assignment->user_id,
            'name' => $assignment->user?->name, 'phone' => $assignment->user?->phone,
            'distributor_id' => $assignment->user?->distributor_id,
            'passcode' => $assignment->passcode,
        ]]);
    }

    public function update(Request $request, FollowUpHrAssignment $assignment)
    {
        $this->authorizeAssignment($assignment);
        $passcode = $request->validate(['passcode' => ['required', 'string', 'max:255']])['passcode'];
        $userId = $this->validatedUserId($request, $assignment);
        try {
            DB::transaction(function () use ($assignment, $userId, $passcode): void {
                if ($assignment->user_id !== $userId) $assignment->enrollment?->delete();
                $assignment->update(['user_id' => $userId, 'passcode' => $passcode]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['user_id' => 'This user is already in your list.']);
        }

        return redirect()->route('follow-up.hr.create-new-id.index')->with('success', 'ID updated.');
    }

    public function destroy(FollowUpHrAssignment $assignment)
    {
        $this->authorizeAssignment($assignment);
        $assignment->delete();

        return redirect()->route('follow-up.hr.create-new-id.index')->with('success', 'ID removed.');
    }

    public function updateAssignmentStatus(Request $request, FollowUpHrAssignment $assignment)
    {
        $this->authorizeAssignment($assignment);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $assignment->update(['is_active' => $data['is_active']]);

        return response()->json(['message' => $assignment->is_active ? 'ID activated.' : 'ID deactivated.',
            'is_active' => $assignment->is_active]);
    }

    private function authorizeAssignment(FollowUpHrAssignment $assignment): void
    {
        abort_unless($assignment->follow_up_hr_id === Auth::guard('follow_up_hr')->id(), 404);
    }

    private function validatedUserId(Request $request, ?FollowUpHrAssignment $assignment = null): int
    {
        $data = $request->validate(['user_id' => ['required', 'integer']]);
        $hr = Auth::guard('follow_up_hr')->user();
        $tree = app(FollowUpDownlineTree::class)->descendants((int) $hr->user_id);
        $user = $this->eligibleAssignmentUsers($tree)->whereKey($data['user_id'])->first();
        if (! $user) {
            throw ValidationException::withMessages(['user_id' => 'Select an LM, TM, or DM user in your downline tree.']);
        }
        if (FollowUpHrAssignment::query()->where('follow_up_hr_id', $hr->id)->where('user_id', $user->id)
            ->when($assignment, fn ($query) => $query->whereKeyNot($assignment->id))->exists()) {
            throw ValidationException::withMessages(['user_id' => 'This user is already in your list.']);
        }

        return $user->id;
    }

    private function eligibleAssignmentUsers(array $tree): \Illuminate\Database\Eloquent\Builder
    {
        return User::query()->whereKey(array_keys($tree))
            ->whereNotNull('distributor_id')->where('distributor_id', '!=', '')
            ->whereHas('skillLevel', fn ($query) => $query->whereIn('code', ['LM', 'TM', 'DM']));
    }
}

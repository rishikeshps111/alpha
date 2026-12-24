<?php

namespace App\Http\Controllers\FollowUp;

use App\Http\Controllers\Controller;
use App\Models\FollowUpAdmin;
use App\Models\FollowUpHr;
use App\Models\User;
use App\Services\FollowUpDownlineTree;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PortalController extends Controller
{
    public function login()
    {
        if (Auth::guard('follow_up_admin')->check()) {
            return redirect()->route('follow-up.hrs.index');
        }
        return view('follow-up.login');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate([
            'distributor_id' => ['required', 'string', 'max:255'],
            'passcode' => ['required', 'string', 'max:255'],
        ]);
        $key = 'follow-up-login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['distributor_id' => 'Too many attempts. Try again later.']);
        }
        $admin = FollowUpAdmin::query()->where('passcode_hash', FollowUpAdmin::passcodeHash($data['passcode']))
            ->whereHas('user', fn ($query) => $query->where('distributor_id', $data['distributor_id']))
            ->first();
        if (! $admin) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['distributor_id' => 'Invalid distributor ID or passcode.']);
        }
        RateLimiter::clear($key);
        Auth::guard('follow_up_hr')->logout();
        Auth::guard('follow_up_admin')->login($admin);
        $request->session()->forget('follow_up_hr_impersonator');
        $request->session()->regenerate();
        return redirect()->route('follow-up.hrs.index');
    }

    public function logout(Request $request)
    {
        Auth::guard('follow_up_admin')->logout();
        Auth::guard('follow_up_hr')->logout();
        $request->session()->forget(['follow_up_impersonator', 'follow_up_hr_impersonator']);
        $request->session()->regenerate();
        return redirect()->route('follow-up.login');
    }

    public function returnToAdmin(Request $request)
    {
        abort_unless(Auth::guard('admin')->check()
            && (int) $request->session()->get('follow_up_impersonator') === Auth::guard('admin')->id(), 403);

        Auth::guard('follow_up_admin')->logout();
        Auth::guard('follow_up_hr')->logout();
        $request->session()->forget(['follow_up_impersonator', 'follow_up_hr_impersonator']);
        $request->session()->regenerate();

        return redirect()->route('admin.follow-up.admins.index');
    }

    public function index(Request $request)
    {
        $admin = Auth::guard('follow_up_admin')->user();
        if ($request->ajax()) {
            return datatables()->eloquent(FollowUpHr::query()->with('user')
                ->where('follow_up_admin_id', $admin->id)->select('follow_up_hrs.*'))
                ->addIndexColumn()
                ->addColumn('user_name', fn (FollowUpHr $hr) => e($hr->user?->name ?? 'Deleted user'))
                ->addColumn('distributor_id', fn (FollowUpHr $hr) => e($hr->user?->distributor_id ?? ''))
                ->addColumn('passcode', fn (FollowUpHr $hr) => e($hr->passcode ?? 'Not set'))
                ->addColumn('action', fn (FollowUpHr $hr) => '<div class="action-btns"><button class="btn-edit follow-up-hr-edit" type="button" data-id="'.$hr->id.'" title="Edit" aria-label="Edit"><i class="fa-solid fa-pen-to-square"></i></button><button class="btn-delete follow-up-hr-delete" type="button" data-id="'.$hr->id.'" title="Delete" aria-label="Delete"><i class="fa-solid fa-trash"></i></button><form action="'.route('follow-up.hrs.enter', $hr).'" method="POST" class="d-inline"><input type="hidden" name="_token" value="'.csrf_token().'"><button class="btn btn-sm btn-success text-white" type="submit" title="Get In"><i class="fa-solid fa-right-to-bracket"></i> Get In</button></form></div>')
                ->rawColumns(['action'])->toJson();
        }
        return view('follow-up.hrs');
    }

    public function searchUsers(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $admin = Auth::guard('follow_up_admin')->user();
        $tree = $this->downlineTree($admin);
        $users = $this->eligibleHrUsers($admin, $tree)
            ->when($term !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('name', 'like', '%'.$term.'%')->orWhere('distributor_id', 'like', '%'.$term.'%')))
            ->get(['id', 'name', 'distributor_id']);
        return response()->json(['results' => $users->map(function (User $user) use ($tree) {
            $path = [];
            $id = $user->id;
            while (isset($tree[$id])) {
                array_unshift($path, $tree[$id]['name']);
                $id = $tree[$id]['upline_id'];
            }
            return [
            'id' => $user->id, 'text' => $user->name,
            'name' => $user->name, 'distributor_id' => $user->distributor_id,
            'sort_path' => implode(' › ', $path),
            ];
        })->sortBy('sort_path')->values()->map(function (array $user) {
            unset($user['sort_path']);
            return $user;
        })->all()]);
    }

    public function store(Request $request)
    {
        $admin = Auth::guard('follow_up_admin')->user();
        $data = $this->validateUser($request, $admin);
        try {
            $hr = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $data['user_id'], 'passcode' => $data['passcode']]);
        } catch (UniqueConstraintViolationException $e) {
            $this->throwHrUniqueError($data);
        }
        return response()->json(['message' => 'HR added.', 'data' => ['id' => $hr->id]], 201);
    }

    public function show(FollowUpHr $hr)
    {
        $this->authorizeHr($hr);
        $hr->load('user');
        return response()->json(['data' => ['id' => $hr->id, 'user_id' => $hr->user_id,
            'user_name' => $hr->user?->name, 'distributor_id' => $hr->user?->distributor_id,
            'passcode' => $hr->passcode]]);
    }

    public function update(Request $request, FollowUpHr $hr)
    {
        $this->authorizeHr($hr);
        $admin = Auth::guard('follow_up_admin')->user();
        $data = $this->validateUser($request, $admin, $hr);
        try {
            $hr->update(['user_id' => $data['user_id'], 'passcode' => $data['passcode']]);
        } catch (UniqueConstraintViolationException $e) {
            $this->throwHrUniqueError($data, $hr);
        }
        return response()->json(['message' => 'HR updated.']);
    }

    public function destroy(FollowUpHr $hr)
    {
        $this->authorizeHr($hr);
        $hr->delete();
        return response()->json(['message' => 'HR deleted.']);
    }

    public function enterHr(Request $request, FollowUpHr $hr)
    {
        $this->authorizeHr($hr);
        abort_unless($hr->user()->exists(), 404);

        Auth::guard('follow_up_hr')->login($hr);
        $request->session()->regenerate();
        $request->session()->put('follow_up_hr_impersonator', Auth::guard('follow_up_admin')->id());

        return redirect()->route('follow-up.hr.check-now');
    }

    private function authorizeHr(FollowUpHr $hr): void
    {
        abort_unless($hr->follow_up_admin_id === Auth::guard('follow_up_admin')->id(), 404);
    }

    private function validateUser(Request $request, FollowUpAdmin $admin, ?FollowUpHr $hr = null): array
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'passcode' => ['required', 'string', 'max:255'],
        ]);
        $user = $this->eligibleHrUsers($admin)->whereKey($data['user_id'])->first();
        if (! $user) {
            throw ValidationException::withMessages(['user_id' => 'Select a TM/DM user in your downline tree.']);
        }
        if (FollowUpHr::query()->where('follow_up_admin_id', $admin->id)->where('user_id', $user->id)
            ->when($hr, fn ($query) => $query->whereKeyNot($hr->id))->exists()) {
            throw ValidationException::withMessages(['user_id' => 'This user is already assigned as HR.']);
        }
        if (FollowUpHr::query()->where('passcode_hash', FollowUpHr::passcodeHash($data['passcode']))
            ->when($hr, fn ($query) => $query->whereKeyNot($hr->id))->exists()) {
            throw ValidationException::withMessages(['passcode' => 'This passcode is already in use.']);
        }
        return $data;
    }

    private function eligibleHrUsers(FollowUpAdmin $admin, ?array $tree = null): Builder
    {
        $tree ??= $this->downlineTree($admin);
        return User::query()->whereNotNull('distributor_id')->where('distributor_id', '!=', '')
            ->whereKey(array_keys($tree))
            ->whereHas('skillLevel', fn (Builder $skill) => $skill->whereIn('code', ['TM', 'DM']));
    }

    private function downlineTree(FollowUpAdmin $admin): array
    {
        return app(FollowUpDownlineTree::class)->descendants((int) $admin->user_id);
    }

    private function throwHrUniqueError(array $data, ?FollowUpHr $hr = null): never
    {
        if (FollowUpHr::query()->where('passcode_hash', FollowUpHr::passcodeHash($data['passcode']))
            ->when($hr, fn ($query) => $query->whereKeyNot($hr->id))->exists()) {
            throw ValidationException::withMessages(['passcode' => 'This passcode is already in use.']);
        }
        throw ValidationException::withMessages(['user_id' => 'This user is already assigned as HR.']);
    }
}

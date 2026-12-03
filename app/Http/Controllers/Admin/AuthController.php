<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notification;
use App\Models\User;
use App\Models\Role;
use App\Models\Team;
use App\Models\Content;
use App\Models\MuxVideo;
use App\Models\MuxVideoViewer;
use App\Models\ContentPlayLog;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
     public function login()
    {
        return view('admin.login');
    }

    public function loginSubmit(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        $adminGuard = Auth::guard('admin');
        $adminGuard->setRememberDuration(60 * 24 * 30);

        if ($adminGuard->attempt($credentials, $request->filled('remember'))) {
            $request->session()->regenerate();
            return redirect()->route('admin.dashboard')->with('success', 'Login successful');
        }

        return back()->with('error', 'Invalid email or password')->withInput();
    }

    public function dashboard()
    {
        $timezone = 'Asia/Kolkata';
        $now = Carbon::now($timezone);

        // Include all activity on the current IST date, including views before 10 PM.
        $windowStart = $now->copy()->setTime(\App\Services\VideoTrackingWindow::START_HOUR, 0, 0);
        $windowEnd = $now->copy()->endOfDay();
        $liveCount = MuxVideoViewer::whereBetween('viewed_at', [
            $windowStart->copy()->utc(),
            $windowEnd->copy()->utc(),
        ])->count();

        // Video Copied Count: ContentPlayLog activity in the current dashboard window.
        $videoCopiedCount = ContentPlayLog::whereBetween('played_at', [
            $windowStart,
            $windowEnd,
        ])->count();

        // Last Training Status Count: total Attendance records from beginning
        $trainingCount = Attendance::count();

        // Keep the existing category totals and show their status breakdown.
        $leaderCounts = User::whereIn('skill_level_id', [1, 2, 3])
            ->selectRaw("skill_level_id, COUNT(*) as total, SUM(CASE WHEN LOWER(status) = 'active' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN LOWER(status) = 'inactive' THEN 1 ELSE 0 END) as inactive")
            ->groupBy('skill_level_id')
            ->get()
            ->keyBy('skill_level_id');
        $lmCount = (int) ($leaderCounts->get(1)?->total ?? 0);
        $tmCount = (int) ($leaderCounts->get(2)?->total ?? 0);
        $dmCount = (int) ($leaderCounts->get(3)?->total ?? 0);
        $leaderStatusCounts = collect([1, 2, 3])->mapWithKeys(fn ($skillLevel) => [$skillLevel => [
            'active' => (int) ($leaderCounts->get($skillLevel)?->active ?? 0),
            'inactive' => (int) ($leaderCounts->get($skillLevel)?->inactive ?? 0),
        ]])->all();

        return view('admin.dashboard', compact(
            'liveCount',
            'videoCopiedCount',
            'trainingCount',
            'lmCount',
            'tmCount',
            'dmCount',
            'leaderStatusCounts',
            'windowStart',
            'windowEnd'
        ));
    }


    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Logged out successfully');
    }
    
    public function markAsRead($id)
    {
        $notification = Notification::findOrFail($id);
        $notification->update(['is_read' => 1]);
    
        return redirect()->back();
    }
    
    public function notificationData()
    {
        $notifications = Notification::latest()->take(5)->get();
        $count = Notification::where('is_read', 0)->count();
    
        $html = view('admin.partials.notification_list', compact('notifications'))->render();
    
        return response()->json([
            'count' => $count,
            'html' => $html
        ]);
    }

    public function profile(){
        $user=Auth::guard('admin')->user();
        $roles = Role::all();
        return view('admin.profile',compact('user','roles'));
    }

     public function edit_profile(){
        $user=Auth::guard('admin')->user();
        return view('admin.edit_profile',compact('user'));
    }

    public function profile_update(Request $request){
        $adminUser = Auth::guard('admin')->user();

        $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|unique:admins,email,' . $adminUser->id,
            'phone_no' =>'required',
        ]);

        $data = [
            'name'    => $request->name,
            'email'   => $request->email,
            'phone' => $request->phone,
        ];

        if ($request->filled('password')) {
            $data['password'] = bcrypt($request->password);
            $data['show_password'] =$request->password;
        }

         if ($request->hasFile('profile_image')) {

            if ($adminUser->profile_image && file_exists(public_path($adminUser->profile_image))) {
                unlink(public_path($adminUser->profile_image));
            }

            $file = $request->file('profile_image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = 'uploads/admin/profile/';

            $file->move(public_path($path), $filename);

            $data['profile_image'] = $path . $filename;
        }


        $adminUser->update($data);

        return redirect()->route('admin.edit_profile')->with('success', 'Profile updated successfully.');
    }
    
    
}

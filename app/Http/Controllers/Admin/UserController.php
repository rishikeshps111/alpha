<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Designation;
use App\Models\Level;
use App\Models\Line;
use App\Models\User;
use App\Models\Notification;
use App\Models\Role;
use App\Models\SkillLevel;
use App\Models\UpLine;
use App\Services\NewUserNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UserController extends Controller
{
    public function index(Request $request)
    {
        if ($request->filled('notification_id')) {
            Notification::where('id', $request->notification_id)->update(['is_read' => 1]);
        }

        $entries = $request->get('entries', 10);
        // All statuses are visible unless the admin explicitly chooses one.
        $request->validate(['status' => 'nullable|in:Active,Inactive']);
        $query = User::query();
        if ($request->filled('status')) {
            $query->whereRaw('LOWER(status) = ?', [strtolower($request->status)]);
        }
        
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('distributor_id', 'LIKE', '%' . $request->search . '%')
                  ->orWhere('name', 'LIKE', '%' . $request->search . '%')
                  ->orWhere('phone', 'LIKE', '%' . $request->search . '%')
                  ->orWhere('mobile_no', 'LIKE', '%' . $request->search . '%');
            });
        }
        
        if ($request->filled('role')) {
                $query->where('role',$request->role );
        }

        if ($request->filled('skill_level')) {
            $query->where('skill_level_id', $request->skill_level);
        }

        // Mobile-login is a filter, not an ordering. A login is represented by
        // at least one persisted API-token session for the user.
        if (in_array($request->query('mobile_login'), ['logged_in', 'not_logged_in'], true)) {
            $hasSession = DB::table('user_api_tokens')
                ->selectRaw('1')
                ->whereColumn('user_api_tokens.user_id', 'users.id');
            $request->query('mobile_login') === 'logged_in'
                ? $query->whereExists($hasSession)
                : $query->whereNotExists($hasSession);
        }
       
        if ($request->query('sort') === 'mobiles' && Schema::hasColumn('user_api_tokens', 'device_id')) {
            $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
            $query->select('users.*')->selectSub(
                DB::table('user_api_tokens')
                    ->selectRaw('COUNT(DISTINCT device_id)')
                    ->whereColumn('user_api_tokens.user_id', 'users.id'),
                'sorted_mobile_count'
            )->orderBy('sorted_mobile_count', $direction);
        }
        $user = $query->orderBy('id', 'desc')->paginate($entries)->appends($request->query());
        if (Schema::hasColumn('user_api_tokens', 'device_id')) {
            $counts = DB::table('user_api_tokens')->whereIn('user_id', $user->pluck('id'))
                ->selectRaw('user_id, COUNT(DISTINCT device_id) as devices, COUNT(*) as sessions, SUM(CASE WHEN device_id IS NULL THEN 1 ELSE 0 END) as unknown_sessions')
                ->groupBy('user_id')->get()->keyBy('user_id');
            foreach ($user as $row) {
                $count = $counts->get($row->id);
                $row->mobile_device_count = (int) ($count->devices ?? 0);
                $row->mobile_session_count = (int) ($count->sessions ?? 0);
                $row->unknown_device_sessions = (int) ($count->unknown_sessions ?? 0);
                if ($row->api_token && !DB::table('user_api_tokens')->where('user_id', $row->id)->where('token', $row->api_token)->exists()) { $row->unknown_device_sessions++; $row->mobile_session_count++; }
            }
        }
        $roles=Role::get();
        $skillLevels = SkillLevel::orderBy('name')->get();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.user.index', compact('user', 'roles', 'skillLevels'))->render()
            ]);
        }
        
        return view('admin.user.index', compact('user', 'roles', 'skillLevels'));
    }

    public function updateAllPasswords(Request $request)
    {
        $validated = $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ]);

        $eligibleUsers = User::query()
            ->where('id', '!=', User::PRIMARY_USER_ID)
            ->where(function ($query) {
                $query->whereNull('email')
                    ->orWhere('email', '!=', User::PRIMARY_USER_EMAIL);
            })
            ->where(function ($query) {
                $query->whereNull('is_protected')
                    ->orWhere('is_protected', false);
            });

        $updatedUsers = DB::transaction(function () use ($eligibleUsers, $validated) {
            $userIds = (clone $eligibleUsers)->pluck('id');

            $updated = $eligibleUsers->update([
                'password' => Hash::make($validated['password']),
                'show_password' => $validated['password'],
                'api_token' => null,
            ]);

            if ($userIds->isNotEmpty() && Schema::hasTable('user_api_tokens')) {
                DB::table('user_api_tokens')->whereIn('user_id', $userIds)->delete();
            }

            return $updated;
        });

        return redirect()->route('admin.users.index')
            ->with('success', "Password updated for {$updatedUsers} non-protected users. Their mobile sessions were revoked.");
    }

    public function create()
    {      
        $lines=Line::get();
        $country=Country::where('status','Active')->get();
        $directorDesignationId = Designation::query()->where('name', 'Director')->value('id');
        $roles = Role::whereNotIn('id', [1, 10])
            ->where(function ($query) use ($directorDesignationId) {
                $query->whereNull('designation_id')
                    ->orWhere('designation_id', '!=', $directorDesignationId);
            })
            ->get();
        // Levels dropdown now shows roles (excluding admin)
        $levels = Role::where('id', '!=', 1)->get();
        $skillLevels = SkillLevel::orderBy('id')->get();
        $starAboveUsers = $this->getStarAboveOptions();
        $directors = $this->getDirectorOptions();
        $uplines=User::get();
        $sponsors = User::where('status', 'Active')->orderBy('name')->get();
        $adminUser = User::where('id', 1)->orWhere('email', 'admin@gmail.com')->first();
        return view('admin.user.create',compact('country','levels','skillLevels','lines','roles','starAboveUsers','directors','uplines','adminUser','sponsors'));
    }

    public function store(Request $request)
    {
        // ✅ Validation
        $request->validate([
            'name'            => 'required|string|min:3|max:255',
            'distributor_id' => [
                    'required',
                    'numeric',
                    'unique:users,distributor_id'
                ],
            'phone'           => 'required|digits:10',
            'email'           => 'nullable|email|max:255|unique:users,email',
            'whatsapp_no'     => 'nullable|digits:10',
            'role'            => 'nullable',
            'skill_level'     => 'required|exists:skill_levels,id',
            'level'           => 'nullable',
            'star_level'      => 'nullable|exists:users,id',
            'director'        => 'nullable',
            'sponsor_id'      => 'nullable|exists:users,id',
            'upline_id'       => 'nullable|integer|exists:users,id',
            'line'            => 'nullable',
            'password'        => 'required|min:6',
            'status'          => 'required|in:Active,Inactive',
            'user_color'      => 'required|in:none,red,green',
            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'email.unique' => 'This email address is already used by another user. Please enter a different email address.',
        ]);

        $whatsapp = $request->whatsapp_no ?? $request->phone;
        
         $role = Role::find($request->role);

        if ($role) {
            $userCount = User::where('role', $role->id)->count();
    
            if ($role->target_users && $userCount >= $role->target_users) {
    
                $nextRole = Role::where('id', '>', $role->id)
                                ->orderBy('id', 'asc')
                                ->first();
    
                if ($nextRole) {
                    $role = $nextRole; 
                }
            }
        }
        
        $profileImage = null;

        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');
        
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        
            $file->move(public_path('uploads/profile'), $filename);
        
            $profileImage = 'uploads/profile/' . $filename;
        }

        // ✅ Create User
        $user=User::create([
            'name'           => $request->name,
            'distributor_id' => $request->distributor_id,
            'email'    => $request->email,
            'phone'          => $request->phone,
            'whatsapp_no'    => $whatsapp,
            'user_color'     => $request->user_color,
            'role'           => $role ? $role->id : null,
            'level_id'       => $request->level,
            'skill_level_id' => $request->skill_level,
            'star_level_id'  => $request->star_level,
            'director_id'    => $request->director,
            'sponsor_id'     => $request->sponsor_id,
            'upline_id'      => $request->upline_id,
            'line_id'        => $request->line,
            'password'       => bcrypt($request->password),
            'show_password' => $request->password,
            'status'         => $request->status,
            'profile_image'  =>$profileImage,
            'jump_in'        => $request->jump_in,
        ]);
        
        app(NewUserNotificationService::class)->notify($user);

        return redirect()->route('admin.users.index') ->with('success', 'User created successfully!');
    }

    public function edit($id)
    {
        $user=User::findorFail($id);       

        if ($user->isProtected()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'The primary admin user cannot be edited.');
        }

        $country=Country::where('status','Active')->get();
        // Levels dropdown now shows roles (excluding admin)
        $levels = Role::where('id', '!=', 1)->get();
        $lines=Line::get();
        $directorDesignationId = Designation::query()->where('name', 'Director')->value('id');
        $roles = Role::whereNotIn('id', [1, 10])
            ->where(function ($query) use ($directorDesignationId, $user) {
                $query->whereNull('designation_id')
                    ->orWhere('designation_id', '!=', $directorDesignationId);
                if ($user && $user->role) {
                    $query->orWhere('id', $user->role);
                }
            })
            ->get();

        $adminUser = User::where('id', 1)->orWhere('email', 'admin@gmail.com')->first();
        $userLevel = $user->level ? strtolower($user->level->name) : '';

        $starAboveUsers = $this->getStarAboveOptions();
        if ($adminUser && $userLevel === 'diamond director') {
            if (!$starAboveUsers->contains('id', $adminUser->id)) {
                $starAboveUsers->push($adminUser);
            }
        }

        $directors = $this->getDirectorOptions();
        if ($adminUser && $userLevel === 'diamond director') {
            if (!$directors->contains('id', $adminUser->id)) {
                $directors->push($adminUser);
            }
        }
        if ($user->director_id) {
            $currentDirector = User::find($user->director_id);
            if ($currentDirector && !$directors->contains('id', $currentDirector->id)) {
                $directors->push($currentDirector);
            }
        }

        $uplines=User::get();
        $sponsors = User::where('status', 'Active')->orderBy('name')->get();
        $skillLevels = SkillLevel::orderBy('id')->get();
        return view('admin.user.edit',compact('user','country','levels','skillLevels','lines','roles','starAboveUsers','directors','uplines','adminUser','sponsors'));
    }


    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->isProtected()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'The primary admin user cannot be edited.');
        }

        $request->validate([
            'name'            => 'required|string|min:3|max:255',
            'distributor_id'  => 'required',
            'phone'           => 'required|digits:10',
            'whatsapp_no'     => 'nullable|digits:10',
            'user_color'      => 'required|in:none,red,green',
            'role'            => 'nullable',
            'skill_level'     => 'required|exists:skill_levels,id',
            'status'          => 'sometimes|required|in:Active,Inactive',
            'level'           => 'nullable',
            'star_level'      => 'nullable|exists:users,id',
            'director'        => 'nullable',
            'sponsor_id'      => 'nullable|exists:users,id',
            'upline_id'       => 'nullable',
            'line'            => 'nullable',
        ]);

        
        if ($request->filled('password')) {
            $user->password = bcrypt($request->password);
            $user->show_password = $request->password;
        }
        
        if ($request->hasFile('profile_image')) {

            // delete old image if exists
            if ($user->profile_image && file_exists(public_path($user->profile_image))) {
                unlink(public_path($user->profile_image));
            }
    
            $image = $request->file('profile_image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('/uploads/profile');
    
            $image->move($destinationPath, $imageName);
    
            $user->profile_image = 'uploads/profile/' . $imageName;
        }


         $user->name           = $request->name;
            $user->distributor_id = $request->distributor_id;
            $user->phone          = $request->phone;
            $user->email    = $request->email;
            $user->whatsapp_no    = $request->whatsapp_no;
            $user->user_color     = $request->user_color;
            $user->role           = $request->role;
            $user->level_id       = $request->level;
            $user->skill_level_id = $request->skill_level;
            $user->star_level_id  = $request->star_level;
            $user->director_id    = $request->director;
            $user->sponsor_id     = $request->sponsor_id;
            $user->upline_id      = $request->upline_id;
            $user->line_id        = $request->line;
            $user->status         = $request->input('status', $user->status);
            $user->jump_in        = $request->jump_in;

        app(\App\Services\UserStatusService::class)->save($user);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully!');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->isProtected()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'The primary admin user cannot be deleted.');
        }

        if ($user->profile_image && file_exists(public_path('uploads/profile/' . $user->profile_image))) {
            unlink(public_path('uploads/profile/' . $user->profile_image));
        }

        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully!');
    }
    
    public function exportCsv()
    {
        $fileName = 'users.csv';
    
        $users = User::get();
    
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];
    
        $columns = ['SL NO', 'Name', 'Distributor ID','Phone','Whatsapp No','Status'];
    
        $callback = function () use ($users, $columns) {
            $file = fopen('php://output', 'w');
    
            // Add Header Row
            fputcsv($file, $columns);
    
            // Add Data Rows
            foreach ($users as $index => $user) {
                fputcsv($file, [
                    $index + 1,
                    $user->name,
                    $user->distributor_id,
                    $user->phone,
                    $user->whatsapp_no,
                    $user->status,
                ]);
            }
    
            fclose($file);
        };
    
        return response()->stream($callback, 200, $headers);
    }

    public function importPage()
    {
        return view('admin.user.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt',
        ]);

        $file = $request->file('import_file');
        $fileHandle = fopen($file, 'r');
        $header = fgetcsv($fileHandle); 

        while (($row = fgetcsv($fileHandle)) !== false) {
            $data = array_combine($header, $row);

            // Lookup IDs from names
            $roleId = Role::where('name', $data['role'])->value('id');
            $levelId = Role::where('name', $data['level'])->value('id');
            $lineId = Line::where('line_name', $data['line'])->value('id');

            User::create([
                'name'          => $data['name'],
                'distributor_id'=> $data['distributor_id'],
                'phone'         => $data['phone'],
                'whatsapp_no'   => $data['whatsapp_no'],
                'role'          => $roleId,
                'level'         => $levelId,
                'star_level'    => $data['star_level'],
                'director'      => $data['director'],
                'upline_id'     => $data['upline_id'],
                'line'          => $lineId,
                'password'      => bcrypt($data['password']),
                'show_password' =>$data['password'],
                'status'        => $data['status'] ?? 'Active',
            ]);
        }

        fclose($fileHandle);

        return redirect()->route('admin.users.index')->with('success', 'Users imported successfully!');
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="users_template.csv"',
        ];

        $columns = ['name', 'distributor_id', 'phone', 'whatsapp_no', 'role', 'level', 'star_level', 'director', 'upline_id', 'line', 'password', 'status'];

        $callback = function() use ($columns) {
            $file = fopen('php://output', 'w');
            // Add header row
            fputcsv($file, $columns);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
    
  public function getUplines($director_id)
    {
        // 1. Get director
        $director = User::where('id', $director_id)
            ->select('id', 'name')
            ->first();
    
        // 2. Get users under this director
        $uplines = User::where('director_id', $director_id)
            ->select('id', 'name')
            ->get();
    
        // 3. Merge director + uplines
        $result = collect();
    
        if ($director) {
            $result->push([
                'id' => $director->id,
                'name' => $director->name
            ]);
        }
    
        foreach ($uplines as $upline) {
            $result->push([
                'id' => $upline->id,
                'name' => $upline->name
            ]);
        }
    
        return response()->json([
            'status' => true,
            'data' => $result
        ]);
    }

    public function getDirectorsByStarAbove($starAboveId)
    {
        $directors = $this->getDirectorOptions()
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                ];
            })
            ->values();

        return response()->json([
            'status' => true,
            'data' => $directors,
        ]);
    }
    
    public function getUplineDetails($id)
    {
        $upline = User::select('id', 'distributor_id')
            ->where('id', $id)
            ->first();
    
        return response()->json([
            'status' => true,
            'data' => $upline
        ]);
    }

    private function getStarAboveOptions()
    {
        return User::where('status', 'Active')
            ->whereIn('level_id', [23, 24, 25]) // Only users with Star Director, Diamond Director, Crown Director levels
            ->select('id', 'name') // Only select needed fields
            ->orderBy('name')
            ->get();
    }

    private function getDirectorOptions()
    {
        // Get users with director roles (IDs 20-25)
        // Role IDs: 20=Bronze Director (BD), 21=Silver Director (SD), 22=Gold Director (GD), 
        //           23=Star Director (STD), 24=Diamond Director (DD), 25=Crown Director (CD)
        return User::where('status', 'Active')
            ->whereIn('level_id', [20, 21, 22, 23, 24, 25])
            ->select('id', 'name') // Only select needed fields
            ->orderBy('name')
            ->get();
    }


}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Barryvdh\DomPDF\Facade\Pdf;

class TeamController extends Controller
{
    public function index(Request $request)
    {       
          $entries = $request->get('entries', 10);
        $query = Team::with(['owner','director']);   
        
         if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
         if ($request->filled('team')) {
            $query->where('id', $request->team);
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->whereBetween('creation_date', [$request->date_from, $request->date_to]);
        }

        if ($request->filled('search')) {
            $query->where(function($q) use ($request){
                $q->where('team_code','LIKE','%'.$request->search.'%')
                ->orWhere('team_title','LIKE','%'.$request->search.'%');
            });
        }

       
        $teams = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.team.index', compact('teams'))->render()
            ]);
        }

        return view('admin.team.index', compact('teams'));
    }

    public function create(){
        $owner=User::where('role',1)->where('status','Active')->get();
        $director=User::where('role',3)->where('status','Active')->get();
          $year = date('Y');

        $lastTeam = Team::latest()->first();
    
        if ($lastTeam) {
            $lastNumber = (int) substr($lastTeam->team_code, -3);
            $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '001';
        }
    
        $teamCode = "AL_TEAM#{$year}#{$newNumber}";
        return view('admin.team.create',compact('owner','director','teamCode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'team_code' => 'required|unique:teams',
            'team_title'=> 'required',
            'team_owner'=> 'nullable|exists:users,id',
            'team_director'=> 'required|exists:users,id',
            'status' => 'required|in:Active,Inactive'
        ]);

        Team::create([
            'team_code' => $request->team_code,
            'team_title'=> $request->team_title,
            'team_owner'=> $request->team_owner,
            'team_director'=> $request->team_director,
            'creation_date'=> now(),
            'status'=> $request->status,
            'team_highlights'=> $request->team_highlights,
            'created_by'=> auth()->id()
        ]);

        return redirect()->route('admin.team.index')->with('success','Team Created');
    }

    public function edit($id)
    {
        $team = Team::findOrFail($id);
        $owner=User::where('role',1)->where('status','Active')->get();
        $director=User::where('role',3)->where('status','Active')->get();

        return view('admin.team.edit', compact('team','owner','director'));
    }

    public function update(Request $request, $id)
    {
        $team = Team::findOrFail($id);

        $request->validate([
            'team_code' => 'required|unique:teams,team_code,'.$id,
            'team_title'=> 'required',
            'team_owner'=> 'nullable|exists:users,id',
            'team_director'=> 'required|exists:users,id',
            'status' => 'required|in:Active,Inactive'
        ]);

        $team->update([
            'team_code' => $request->team_code,
            'team_title'=> $request->team_title,
            'team_owner'=> $request->team_owner,
            'team_director'=> $request->team_director,
            'status'=> $request->status,
            'team_highlights'=> $request->team_highlights,
        ]);

        return redirect()->route('admin.team.index')->with('success','Team Updated');
    }

    public function members(Request $request,$id)
    {
        $entries = $request->get('entries', 10);
        $query = TeamMember::with(['user','referrer'])
                    ->where('team_id',$id);   
         if ($request->filled('role')) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('role', $request->role);
            });
        }
         
         if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
        $members = $query->orderBy('id', 'desc')->paginate($entries);
        $team = Team::findOrFail($id);
        $roles=Role::all();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.team.members', compact('team','members','roles'))->render()
            ]);
        }

        return view('admin.team.members', compact('team','members','roles'));
    }

    public function delete($id)
    {
        Team::findOrFail($id)->delete();
        return back()->with('success','Deleted successfully');
    }

    public function changeStatus($id)
    {
        $team = Team::findOrFail($id);
        $team->status = $team->status == 'Active' ? 'Inactive' : 'Active';
        $team->save();

        return back()->with('success','Status Changed successfully');
    }

    public function addMember($id)
    {
        $team = Team::findOrFail($id);

        // $users = User::whereNotIn('id', function($q){
        //     $q->select('user_id')->from('team_members');
        // })->get(); // exclude already added users
        
        $users=User::where('status','Active')->where('director_id',$team->team_director)->get();
        
        $referrer=User::where('status','Active')->get();

        return view('admin.team.add-member', compact('team','users','referrer'));
    }

    public function storeMember(Request $request)
    {
        $request->validate([
            'team_id'    => 'required|exists:teams,id',
            'user_id'    => 'required|exists:users,id',
            // 'order_no'   => 'required|numeric',
            'status'     => 'required|in:Active,Inactive,BlackList',
        ]);

        // Check referral
        if ($request->referred_by) {
            if (!User::where('id', $request->referred_by)->exists()) {
                return back()->with('error','Invalid Referrer');
            }
        }

        // Prevent duplicate
        if (TeamMember::where('user_id',$request->user_id)->exists()) {
            return back()->with('error','User already in a team');
        }

        TeamMember::create([
            'team_id'     => $request->team_id,
            'user_id'     => $request->user_id,
            'order_no'    => $request->order_no,
            'referred_by' => $request->referred_by,
            'status'      => $request->status,
        ]);

        Team::where('id',$request->team_id)->increment('total_members');

        return redirect()->route('admin.team.members',$request->team_id)
                        ->with('success','Member added successfully');
    }
    
    public function exportMembers(Request $request, $id)
    {
        $query = TeamMember::with(['user','referrer'])
                    ->where('team_id', $id);
    
        if ($request->filled('role')) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('role', $request->role);
            });
        }
        
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
    
        $members = $query->orderBy('id','desc')->get();
    
        $response = new StreamedResponse(function () use ($members) {
            $handle = fopen('php://output', 'w');
    
            fputcsv($handle, [
                'Name',
                'Phone',
                'Referred By',
                'Role',
                'Position',
                'Date',
                'Status',
                'Order No'
            ]);
    
            // ✅ Data
            foreach ($members as $item) {
                fputcsv($handle, [
                    $item->user->name ?? '',
                    $item->user->phone ?? '',
                    $item->referrer->name ?? '-',
                    $item->user->role ?? '',
                    $item->user->position ?? '',
                    \Carbon\Carbon::parse($item->created_at)->format('d-m-Y'),
                    $item->status,
                    $item->order_no
                ]);
            }
    
            fclose($handle);
        });
    
        $fileName = "team_members.csv";
    
        return response()->streamDownload($response, $fileName, [
            "Content-Type" => "text/csv",
        ]);
    }
    
     public function team_tracking_old(Request $request)
    {
        $teams = Team::all();

        $selectedTeam = null;
        $owner = null;
        $members = collect();
        $directorsCount = 0;
        $director=0;

        if ($request->filled('team_id')) {

            $selectedTeam = Team::find($request->team_id);

            if ($selectedTeam) {

                // Owner details
                $owner = User::find($selectedTeam->team_owner);

                // Members
                $query = TeamMember::with(['user','referrer'])
                            ->where('team_id', $selectedTeam->id);

                // Role filter
                if ($request->filled('role')) {
                    $query->whereHas('user', function($q) use ($request) {
                        $q->where('role', $request->role);
                    });
                }

                $members = $query->get()->sortBy('id');

                // Directors count
                // $directorsCount = TeamMember::where('team_id', $selectedTeam->id)
                //                     ->whereHas('user', function($q){
                //                         $q->where('role', 'Director');
                //                     })->count();
                  $director = User::find($selectedTeam->team_director);   
                  $directorsCount = $director ? 1 : 0;
                
            }
        }

        return view('admin.team_tracking.index', compact(
            'teams','selectedTeam','owner','members','directorsCount','director'
        ));
    }
    
    public function team_tracking(Request $request)
{
    $teams = Team::all();

    $selectedTeam = null;
    $owner = null;
    $director = null;

    $members = collect();
    $summary = [
        'total' => 0,
        'directors' => 0,
        'owners' => 0,
        'members' => 0,
    ];

    if ($request->filled('team_id')) {

        $selectedTeam = Team::find($request->team_id);

        if ($selectedTeam) {

            $owner = User::find($selectedTeam->team_owner);
            $director = User::find($selectedTeam->team_director);

            $query = TeamMember::with(['user', 'referrer'])
                ->where('team_id', $selectedTeam->id);

            // Role filter
            if ($request->filled('role')) {
                $query->whereHas('user', function ($q) use ($request) {
                    $q->where('role', $request->role);
                });
            }

            $members = $query->orderBy('order_no')->get();

            // SUMMARY CALCULATION
            $summary['total'] = $members->count();

            $summary['directors'] = $members->where('user.roles.name', 'Director')->count();
            $summary['owners'] = $members->where('user.roles.name', 'Owner')->count();
            $summary['members'] = $members->where('user.roles.name', 'Member')->count();
        }
    }

    return view('admin.team_tracking.index', compact(
        'teams',
        'selectedTeam',
        'owner',
        'director',
        'members',
        'summary'
    ));
}

    public function exportPdf(Request $request)
    {
         $teams = Team::all();

        $selectedTeam = null;
        $owner = null;
        $members = collect();
        $director = null;
    
        if ($request->filled('team_id')) {
    
            $selectedTeam = Team::find($request->team_id);
    
            if ($selectedTeam) {
    
                $owner = User::find($selectedTeam->team_owner);
    
                $members = TeamMember::with(['user'])
                            ->where('team_id', $selectedTeam->id)
                            ->get();
    
                $director = User::find($selectedTeam->team_director);
            }
        }
    
        $pdf = Pdf::loadView('admin.team_tracking.export', compact(
            'selectedTeam','owner','members','director'
        ))->setPaper('a4', 'portrait');
    
        return $pdf->download('team-tracking.pdf');
       
    }


}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
     public function create()
    {
        $users = User::all();
        $roles=Role::all();
        return view('admin.notifications.send', compact('users','roles'));
    }

    // Store Notification
    public function store(Request $request)
    {
        $request->validate([
            'title'       => 'required',
            'message'     => 'required',
            'target_role' => 'required',
        ]);

        Notification::create([
            'title'      => $request->title,
            'message'    => $request->message,
            'from_user'  => 'Admin',
            'to_user'    => $request->target_role, 
            'priority'   => $request->priority,
            'is_read'    => 0,
            'created_at' => now(),
        ]);

        return back()->with('success', 'Notification sent successfully!');
    }

    // Logs Page
    public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = Notification::query();     
        
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'LIKE', '%' . $request->search . '%');
            });
        }
       
        $notifications = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.notifications.logs', compact('notifications'))->render()
            ]);
        }
        
        return view('admin.notifications.logs', compact('notifications'));
    }
}

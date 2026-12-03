<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrimeMeeting;
use App\Models\User;
use Illuminate\Http\Request;

class PrimeMeetingController extends Controller
{
    public function index()
    {
        $meetings = PrimeMeeting::getUserMeetings()->paginate(20);
        return view('admin.sessions.prime-meetings.index', compact('meetings'));
    }

    public function create()
    {
        $users = User::where('status', 'Active')
            ->whereIn('level_id', [20, 21, 22, 23, 24, 25]) // Bronze, Silver, Gold, Star, Diamond, Crown Directors
            ->orderBy('name')
            ->get();
        return view('admin.sessions.prime-meetings.create', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id|unique:prime_meetings,user_id,NULL,id,is_general,0',
            'zoom_link' => 'required|string|url|max:255',
            'meeting_time' => 'required|date_format:H:i',
        ]);

        PrimeMeeting::create([
            'user_id' => $request->user_id,
            'zoom_link' => $request->zoom_link,
            'meeting_time' => $request->meeting_time,
            'is_general' => false,
        ]);

        return redirect()->route('admin.sessions.prime-meetings.index')
            ->with('success', 'Prime Meeting link created successfully!');
    }

    public function edit($id)
    {
        $meeting = PrimeMeeting::where('is_general', false)->findOrFail($id);
        $users = User::where('status', 'Active')
            ->whereIn('level_id', [20, 21, 22, 23, 24, 25]) // Bronze, Silver, Gold, Star, Diamond, Crown Directors
            ->orderBy('name')
            ->get();
        return view('admin.sessions.prime-meetings.edit', compact('meeting', 'users'));
    }

    public function update(Request $request, $id)
    {
        $meeting = PrimeMeeting::where('is_general', false)->findOrFail($id);

        $request->validate([
            'user_id' => 'required|exists:users,id|unique:prime_meetings,user_id,' . $id . ',id,is_general,0',
            'zoom_link' => 'required|string|url|max:255',
            'meeting_time' => 'required|date_format:H:i',
        ]);

        $meeting->update([
            'user_id' => $request->user_id,
            'zoom_link' => $request->zoom_link,
            'meeting_time' => $request->meeting_time,
        ]);

        return redirect()->route('admin.sessions.prime-meetings.index')
            ->with('success', 'Prime Meeting link updated successfully!');
    }

    public function destroy($id)
    {
        $meeting = PrimeMeeting::where('is_general', false)->findOrFail($id);
        $meeting->delete();

        return redirect()->route('admin.sessions.prime-meetings.index')
            ->with('success', 'Prime Meeting link deleted successfully!');
    }

    public function updateStatus(Request $request, $id)
    {
        $meeting = PrimeMeeting::where('is_general', false)->findOrFail($id);
        $meeting->update(['status' => $request->boolean('status')]);

        return redirect()->route('admin.sessions.prime-meetings.index')
            ->with('success', 'Prime Meeting link status updated successfully.');
    }
}

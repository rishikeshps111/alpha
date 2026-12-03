<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;

class AnnouncementApiController extends Controller
{
    public function show(Announcement $announcement)
    {
        abort_unless($announcement->status === 'active', 404);
        return response()->json(['status' => true, 'data' => $announcement->only(['id', 'title', 'description', 'position'])]);
    }

    /** Return only announcements intended for the application UI. */
    public function index()
    {
        $announcements = Announcement::query()
            ->where('status', 'active')
            ->orderBy('position')
            ->orderBy('id')
            ->get(['id', 'title', 'description', 'position']);

        return response()->json([
            'status' => true,
            'message' => 'Announcements fetched successfully.',
            'data' => $announcements,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GeneralSetting;
use App\Models\PrimeMeeting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrimeMeetingApiController extends Controller
{
    public function index(): JsonResponse
    {
        $meeting = PrimeMeeting::where('is_general', true)->where('status', true)->first();
        $primeMeetingVisible = GeneralSetting::query()->value('prime_meeting_visible');

        return response()->json([
            'status' => true,
            'message' => 'Prime meeting configuration fetched successfully',
            'prime_meeting_visible' => $primeMeetingVisible === null ? true : (bool) $primeMeetingVisible,
            'data' => $meeting ? [
                'zoom_link' => $meeting->zoom_link,
                'meeting_time' => $meeting->meeting_time,
                ...((app(\App\Services\AppTimingService::class)->prime($meeting, $primeMeetingVisible === null ? true : (bool) $primeMeetingVisible)) ?? []),
            ] : null,
        ]);
    }

    public function userMeeting(Request $request): JsonResponse
    {
        if (! (GeneralSetting::first()->user_prime_meetings_visible ?? true)) {
            return response()->json(['status' => true, 'message' => 'User prime meetings are currently hidden.', 'data' => null]);
        }
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        // Only return user's own prime meeting (is_general=false, user_id=$user->id)
        // Do NOT return upline's meeting or general meetings
        $userMeeting = PrimeMeeting::where('is_general', false)
            ->where('user_id', $user->id)
            ->whereNotNull('user_id')
            ->where('status', true)
            ->latest('created_at')
            ->first();

        return response()->json([
            'status' => true,
            'message' => 'Morning meeting fetched successfully',
            'data' => $userMeeting ? [
                'id' => $userMeeting->id,
                'zoom_link' => $userMeeting->zoom_link,
                'meeting_time' => $userMeeting->meeting_time,
                'is_user_specific' => true,
            ] : null,
        ]);
    }

    public function store(Request $request): JsonResponse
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
                'message' => 'You do not have permission to manage the Prime Meeting link.',
            ], 403);
        }

        $request->validate([
            'zoom_link' => 'required|string|url|max:255',
            'meeting_time' => 'required|date_format:H:i',
        ]);

        // Check if user already has a prime meeting
        $existingMeeting = PrimeMeeting::where('user_id', $user->id)
            ->where('is_general', false)
            ->first();

        if ($existingMeeting) {
            return response()->json([
                'status' => false,
                'message' => 'User already has a morning meeting. Use update endpoint to modify.',
            ], 409);
        }

        $meeting = PrimeMeeting::create([
            'user_id' => $user->id,
            'zoom_link' => $request->zoom_link,
            'meeting_time' => $request->meeting_time,
            'is_general' => false,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Morning meeting created successfully',
            'data' => [
                'id' => $meeting->id,
                'zoom_link' => $meeting->zoom_link,
                'meeting_time' => $meeting->meeting_time,
                'is_user_specific' => true,
            ],
        ], 201);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $request->validate([
            'zoom_link' => 'required|string|url|max:255',
            'meeting_time' => 'required|date_format:H:i',
        ]);

        $meeting = PrimeMeeting::where('user_id', $user->id)
            ->where('is_general', false)
            ->first();

        if (!$meeting) {
            return response()->json([
                'status' => false,
                'message' => 'Morning meeting not found for this user. Use create endpoint to add.',
            ], 404);
        }

        $meeting->update([
            'zoom_link' => $request->zoom_link,
            'meeting_time' => $request->meeting_time,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Morning meeting updated successfully',
            'data' => [
                'id' => $meeting->id,
                'zoom_link' => $meeting->zoom_link,
                'meeting_time' => $meeting->meeting_time,
                'is_user_specific' => true,
            ],
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $meeting = PrimeMeeting::where('user_id', $user->id)
            ->where('is_general', false)
            ->first();

        if (!$meeting) {
            return response()->json([
                'status' => false,
                'message' => 'Morning meeting not found for this user',
            ], 404);
        }

        $meeting->delete();

        return response()->json([
            'status' => true,
            'message' => 'Morning meeting deleted successfully',
        ]);
    }
}

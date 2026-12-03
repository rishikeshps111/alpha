<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Emoji;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserEmojiController extends Controller
{
    /**
     * Retrieve the user's custom emoji selections.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $user->load('emoji');

        $data = [];
        if ($user->emoji) {
            $data[] = [
                'id' => $user->emoji_id,
                'emoji_id' => $user->emoji_id,
                'emoji' => $user->emoji->emoji,
                'created_at' => $user->updated_at, // Use user updated_at as proxy for selection time
                'updated_at' => $user->updated_at,
            ];
        }

        return response()->json([
            'status' => true,
            'message' => 'User emojis retrieved successfully',
            'data' => $data,
        ]);
    }

    /**
     * Update the user's selected emoji.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $request->validate([
            'emoji_id' => 'required|integer|exists:emojis,id',
        ]);

        $user->update([
            'emoji_id' => $request->emoji_id
        ]);

        $user->load('emoji');

        return response()->json([
            'status' => true,
            'message' => 'Emoji updated successfully',
            'data' => [
                'id' => $user->emoji_id,
                'emoji_id' => $user->emoji_id,
                'emoji' => $user->emoji?->emoji,
                'created_at' => $user->updated_at,
                'updated_at' => $user->updated_at,
            ]
        ]);
    }

    /**
     * Retrieve the master list of emojis.
     */
    public function masterList(Request $request): JsonResponse
    {
        $emojis = Emoji::orderBy('id', 'asc')->get();

        return response()->json([
            'status' => true,
            'message' => 'Master emojis retrieved successfully',
            'data' => $emojis->map(fn($item) => [
                'id' => $item->id,
                'emoji' => $item->emoji,
            ]),
        ]);
    }
}

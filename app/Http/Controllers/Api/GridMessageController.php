<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GridMessage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class GridMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        $messages = GridMessage::where('user_id', $user->id)->get();

        // Total grid cells: 10 rows x 10 columns = 100 cells
        $totalCells = 10 * 10;

        // Rejected: count of cells with status = 'rejected' (first fill)
        $rejectedCount = $messages->filter(fn($item) => $item->status === 'rejected')->count();

        // Recycled: count of cells with status = 'recycled' (subsequent updates)
        $recycledCount = $messages->filter(fn($item) => $item->status === 'recycled')->count();

        // Balance: empty cells (total - all filled cells)
        $filledCount = $rejectedCount + $recycledCount;
        $balanceCount = $totalCells - $filledCount;

        return response()->json([
            'status' => true,
            'message' => 'Grid messages retrieved successfully',
            'counts' => [
                'rejected' => $rejectedCount,
                'recycled' => $recycledCount,
                'balance' => $balanceCount,
                'total' => $totalCells,
            ],
            'data' => $messages->map(fn($item) => [
                'id' => $item->id,
                'row' => $item->row,
                'col' => $item->col,
                'message' => $item->message,
                'status' => $item->status,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ]),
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

        $request->validate([
            'row' => 'required|integer|min:0|max:9',
            'col' => 'required|integer|min:0|max:9',
            'message' => 'nullable|string',
        ]);

        $existing = GridMessage::where('user_id', $user->id)
            ->where('row', $request->row)
            ->where('col', $request->col)
            ->first();

        // Determine status based on whether this cell had content before
        // rejected: first time being filled
        // recycled: being updated after already being filled
        $status = 'rejected';
        if ($existing && !empty($existing->message)) {
            // This cell already had content, so updating it makes it recycled
            $status = 'recycled';
        }

        $gridMessage = GridMessage::updateOrCreate(
            [
                'user_id' => $user->id,
                'row' => $request->row,
                'col' => $request->col,
            ],
            [
                'message' => $request->message,
                'status' => $status,
                'was_recycled' => $status === 'recycled' || ($existing?->was_recycled ?? false),
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Grid message saved successfully',
            'data' => [
                'id' => $gridMessage->id,
                'row' => $gridMessage->row,
                'col' => $gridMessage->col,
                'message' => $gridMessage->message,
                'status' => $gridMessage->status,
                'created_at' => $gridMessage->created_at,
                'updated_at' => $gridMessage->updated_at,
            ]
        ]);
    }
}

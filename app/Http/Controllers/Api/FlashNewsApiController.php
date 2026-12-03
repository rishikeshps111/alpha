<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FlashNews;
use Illuminate\Http\JsonResponse;

class FlashNewsApiController extends Controller
{
    public function index(): JsonResponse
    {
        $news = FlashNews::orderBy('id', 'asc')->get();

        return response()->json([
            'status' => true,
            'message' => 'Flash news fetched successfully',
            'data' => $news->map(fn($item) => [
                'id' => $item->id,
                'news_text' => $item->news_text,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ]),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyLevelAttempt;
use App\Services\DailyLevelService;
use App\Services\QuizReportService;
use Illuminate\Http\Request;

class DailyLevelApiController extends Controller
{
    public function current(Request $request, DailyLevelService $service)
    {
        return response()->json(['status' => true, 'data' => $service->current($request->user())]);
    }

    public function submit(Request $request, DailyLevelService $service)
    {
        if ($request->has('day') && !$request->has('level')) $request->merge(['level' => $request->input('day')]);
        $data = $request->validate([
            'level' => 'required|integer|between:1,365',
            'answers' => 'required|array|size:10',
            'answers.*.question_id' => 'required|integer|between:1,10|distinct',
            'answers.*.answer' => 'required|boolean',
        ]);

        $result = $service->submit($request->user(), (int) $data['level'], $data['answers']);
        $result['share'] = app(QuizReportService::class)->receipt($request->user(), $result['attempt']);

        return response()->json(['status' => true, 'message' => $result['share']['message'], 'data' => $result], 201);
    }

    public function history(Request $request, DailyLevelService $service)
    {
        $history = DailyLevelAttempt::where('user_id', $request->user()->id)->orderByDesc('attempt_date')->paginate(30);
        $history->through(fn ($attempt) => $service->result($attempt));

        return response()->json(['status' => true, 'data' => $history]);
    }
}

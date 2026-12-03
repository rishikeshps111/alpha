<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyLevel;
use App\Models\DailyLevelAttempt;
use Illuminate\Http\Request;

class DailyLevelController extends Controller
{
    public function index()
    {
        return view('admin.daily-levels.index', ['levels' => DailyLevel::orderBy('number')->paginate(30)]);
    }

    public function edit(DailyLevel $dailyLevel)
    {
        return view('admin.daily-levels.edit', ['level' => $dailyLevel]);
    }

    public function update(Request $request, DailyLevel $dailyLevel)
    {
        $data = $request->validate([
            'passing_mark' => 'sometimes|integer|between:1,10',
            'is_active' => 'required|boolean',
            'questions' => 'required|array|size:10',
            'questions.*.text' => 'required|string|max:1000',
            'questions.*.correct_answer' => 'sometimes|boolean',
        ]);
        $data['questions'] = array_map(fn ($q) => ['text' => $q['text'], 'correct_answer' => (bool) ($q['correct_answer'] ?? true)], array_values($data['questions']));
        $dailyLevel->update($data);

        return redirect()->route('admin.daily-levels.index')->with('success', 'Day saved successfully.');
    }

    public function attempts(Request $request)
    {
        $request->validate(['user_id' => 'nullable|integer', 'level' => 'nullable|integer|between:1,365']);
        $attempts = DailyLevelAttempt::with('user')->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->filled('level'), fn ($q) => $q->where('level_number', $request->level))->orderByDesc('id')->paginate(30)->withQueryString();

        return view('admin.daily-levels.attempts', compact('attempts'));
    }
}

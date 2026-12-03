<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\QuizReportService;
use Illuminate\Http\Request;
class QuizReportController extends Controller
{
    public function index(Request $request, QuizReportService $reports)
    {
        $request->validate(['user_id' => 'nullable|integer|exists:users,id', 'week_ending' => 'nullable|date_format:Y-m-d']);
        $report = $request->filled('user_id') ? $reports->forUser(User::findOrFail($request->user_id), $request->query('week_ending')) : null;
        return view('admin.daily-levels.reports', compact('report'));
    }
}

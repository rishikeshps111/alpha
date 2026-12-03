<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\QuizReportService;
use Illuminate\Http\Request;
class QuizReportController extends Controller
{
    public function index(Request $request, QuizReportService $reports)
    {
        return response()->json(['status' => true, 'data' => $this->report($request, $reports)]);
    }
    public function download(Request $request, QuizReportService $reports, \App\Services\QuizReportImageService $images)
    {
        $report = $this->report($request, $reports);
        $period = $request->query('period');
        $image = $images->renderAttendance($report, $period ?: 'weekly', $request->user()->profile_image);
        $filename = $period ? 'crown-attendance-'.$period.'.png' : 'quiz-report.png';
        return response($image, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function report(Request $request, QuizReportService $reports): array
    {
        $data = $request->validate([
            'period' => 'nullable|in:day,weekly',
            'date' => 'nullable|date_format:Y-m-d',
            'week_ending' => 'nullable|date_format:Y-m-d',
        ]);

        $report = ($data['period'] ?? null) === 'day'
            ? $reports->daily($request->user(), $data['date'] ?? null)
            : $reports->forUser($request->user(), $data['week_ending'] ?? null);

        if ($report === null) {
            abort(response()->json([
                'status' => false,
                'code' => 'CROWN_ATTENDANCE_REPORT_NOT_FOUND',
                'message' => 'No Crown Attendance report is available for the selected date.',
            ], 404));
        }

        return $report;
    }
}

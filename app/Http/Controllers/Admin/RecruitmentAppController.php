<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RecruitmentReportService;
use Illuminate\Http\Request;

class RecruitmentAppController extends Controller
{
    public function index(Request $request, RecruitmentReportService $report)
    {
        $filters = $this->filters($request);
        $registrations = $report->registrations($filters)->paginate(20)->withQueryString();

        return response()->view('admin.recruitment-app.index', compact('registrations', 'filters'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $visitor, RecruitmentReportService $report)
    {
        $filters = $this->filters($request);
        $visitor = $report->visitor($visitor);
        $visits = $report->visits($visitor, $filters)->paginate(30)->withQueryString();

        return response()->view('admin.recruitment-app.show', compact('visitor', 'visits', 'filters'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'search' => 'nullable|string|max:255',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('date_from') ? ['after_or_equal:date_from'] : [])],
            'page' => 'nullable|integer|min:1',
        ]);
    }
}

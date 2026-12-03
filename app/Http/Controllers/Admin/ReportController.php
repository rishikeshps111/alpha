<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\GeneratedReport;
use App\Models\GeneratedReportUserFile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = GeneratedReport::query()->latest('created_at');

        if ($request->filled('search')) {
            $query->where('report_title', 'like', '%' . $request->search . '%');
        }

        $reports = $query->latest()->paginate($entries);

        return view('admin.report.index', compact('reports'));
    }

    public function create()
    {
        $users = User::orderBy('name')->get();

        return view('admin.report.create', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $data['cell_data'] = $this->normalizeCellData($request, (int) $data['row_count'], (int) $data['column_count']);
        $data['send_to_all'] = $request->boolean('send_to_all');
        $data['recipient_user_ids'] = $data['send_to_all']
            ? []
            : array_map('intval', $request->input('recipient_user_ids', []));

        GeneratedReport::create($data);

        return redirect()->route('admin.reports.index')->with('success', 'Report created successfully.');
    }

    public function edit($id)
    {
        $report = GeneratedReport::findOrFail($id);
        $users = User::orderBy('name')->get();

        return view('admin.report.edit', compact('report', 'users'));
    }

    public function update(Request $request, $id)
    {
        $report = GeneratedReport::findOrFail($id);
        $data = $this->validatedData($request);
        $data['cell_data'] = $this->normalizeCellData($request, (int) $data['row_count'], (int) $data['column_count']);
        $data['send_to_all'] = $request->boolean('send_to_all');
        $data['recipient_user_ids'] = $data['send_to_all']
            ? []
            : array_map('intval', $request->input('recipient_user_ids', []));

        $report->update($data);

        return redirect()->route('admin.reports.index')->with('success', 'Report updated successfully.');
    }

    public function destroy($id)
    {
        $report = GeneratedReport::findOrFail($id);
        $report->delete();

        return redirect()->route('admin.reports.index')->with('success', 'Report deleted successfully.');
    }

    public function userFiles(Request $request, $id)
    {
        $report = GeneratedReport::findOrFail($id);
        $entries = $request->get('entries', 10);

        $query = GeneratedReportUserFile::with('user')
            ->where('generated_report_id', $report->id)
            ->latest('created_at');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('user', function ($builder) use ($search) {
                $builder->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('distributor_id', 'like', '%' . $search . '%');
            });
        }

        $userFiles = $query->paginate($entries);

        return view('admin.report.user-files', compact('report', 'userFiles'));
    }

    public function dangerZoneView(Request $request)
    {
        $entries = $request->get('entries', 10);
    
        $admin = \Illuminate\Support\Facades\Auth::guard('admin')->user();
        $userEquivalent = null;
        if ($admin && $admin->email !== 'admin@gmail.com') {
            $userEquivalent = User::where('email', $admin->email)->first();
        }

        $query = User::with(['level', 'roles', 'director', 'upline']);
        if ($userEquivalent) {
            $query->where(function ($q) use ($userEquivalent) {
                $q->where('director_id', $userEquivalent->id)
                  ->orWhere('star_level_id', $userEquivalent->id);
            });
        }
        $allUsers = $query->get();
    
        $dangerUsers = $allUsers->filter(function ($user) {
    
            $lastAttendance = Attendance::where('user_id', $user->id)
                ->orderBy('date', 'desc')
                ->first();
    
            $days = $lastAttendance
                ? \Carbon\Carbon::parse($lastAttendance->date)->diffInDays(now())
                : 999;
    
            return $days > 2;
        });
    
        // ✅ MANUAL PAGINATION (IMPORTANT)
        $page = $request->get('page', 1);
    
        $users = new \Illuminate\Pagination\LengthAwarePaginator(
            $dangerUsers->forPage($page, $entries),
            $dangerUsers->count(),
            $entries,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    
        return view('admin.report.danger_zone', compact('users'));
    }

        private function validatedData(Request $request): array
        {
            $data = $request->validate([
                'report_title' => 'required|string|max:255',
                'row_count' => 'required|integer|min:1|max:30',
                'column_count' => 'required|integer|min:1|max:15',
                'recipient_user_ids' => 'nullable|array',
                'recipient_user_ids.*' => 'nullable|exists:users,id',
            ]);

            if (!$request->boolean('send_to_all') && empty($request->input('recipient_user_ids', []))) {
                throw ValidationException::withMessages([
                    'recipient_user_ids' => 'Select at least one user or choose all users.',
                ]);
            }

            return $data;
        }

        private function normalizeCellData(Request $request, int $rows, int $columns): array
        {
            $cells = $request->input('cell_data', []);
            $normalized = [];

            for ($row = 0; $row < $rows; $row++) {
                for ($column = 0; $column < $columns; $column++) {
                    $normalized[$row][$column] = trim((string) data_get($cells, $row . '.' . $column, ''));
                }
            }

            return $normalized;
        }


}
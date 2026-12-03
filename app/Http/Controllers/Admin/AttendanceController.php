<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Role;
use App\Models\SessionSchedule;
use App\Models\User;
use App\Services\ZoomAttendanceReportService;
use App\Support\AttendanceStatusCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AttendanceExport;
use Barryvdh\DomPDF\Facade\Pdf;
use RuntimeException;

class AttendanceController extends Controller
{

     public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = Attendance::query()->with(['user', 'roles', 'sessions', 'attendanceLogs']);     
        
         if ($request->filled('search')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'LIKE', '%' . $request->search . '%')
                ->orWhere('phone', 'LIKE', '%' . $request->search . '%');
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('session')) {
            $query->where('session', $request->session);
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {

            $from = date('Y-m-d', strtotime($request->date_from));
            $to = date('Y-m-d', strtotime($request->date_to));
        
            $query->whereBetween('date', [$from, $to]);
        
        } elseif ($request->filled('date_from')) {
        
            $from = date('Y-m-d', strtotime($request->date_from));
        
            $query->whereDate('date', $from);
        }
       
        $attendance = $query->orderBy('id', 'desc')->paginate($entries);
        $attendance->getCollection()->transform(function ($record) {
            $metrics = AttendanceStatusCalculator::forAttendance($record);
            $record->computed_status = $metrics['status'];
            $record->attended_minutes = $metrics['attended_minutes'];

            return $record;
        });

        $roles=Role::get();
        $sessions=SessionSchedule::get();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.attendance.index', compact('attendance','roles','sessions'))->render()
            ]);
        }
        
        return view('admin.attendance.index', compact('attendance','roles','sessions'));
    }

     public function create()
    {
        $roles=Role::get();
        $sessions=SessionSchedule::get();
        return view('admin.attendance.create',compact('roles','sessions'));
    }

    public function loadUsers(Request $request)
    {
        $users = User::where('role', $request->role)->whereDoesntHave('attendances', function($query) use ($request) {
            $query->where('date', $request->date)
                  ->where('session', $request->session);
        })->get();

        return view('admin.attendance.partials.table', compact('users', 'request'));
    }

    // Store Attendance
    public function store(Request $request)
    {
        $session = SessionSchedule::find($request->session);

        foreach ($request->user_id as $key => $userId) {

            $start = $request->start_time[$key];
            $end   = $request->end_time[$key];

            // Auto Status Logic
            $status = $request->status[$key] ?? $this->calculateStatus($session, $start, $end);

            Attendance::updateOrCreate(
                [
                    'user_id' => $userId,
                    'date'    => $request->date,
                    'session' => $request->session,
                ],
                [
                    'role'       => $request->role,
                    'start_time' => $start,
                    'end_time'   => $end,
                    'status'     => $status,
                    'remarks'    => $request->remarks[$key] ?? null,
                    'created_by' => auth()->id(),
                ]
            );
        }

        return redirect()->route('admin.attendance.index')->with('success', 'Attendance saved successfully!');
    }

    // Status Logic Function
    private function calculateStatus(?SessionSchedule $session, $start, $end)
    {
        return AttendanceStatusCalculator::statusFromTimes($session, $start, $end);
    }


    public function export(Request $request)
    {
        $filters = $request->all();

        // Excel
        if ($request->format == 'xlsx') {
            return Excel::download(new AttendanceExport($filters), 'attendance.xlsx');
        }

        // CSV
        if ($request->format == 'csv') {
            return Excel::download(new AttendanceExport($filters), 'attendance.csv');
        }

        // PDF
        if ($request->format == 'pdf') {

            $data = (new AttendanceExport($filters))->collection();

            $pdf = Pdf::loadView('admin.attendance.pdf', compact('data'));

            return $pdf->download('attendance.pdf');
        }
    }

    public function sync(Request $request, ZoomAttendanceReportService $zoomAttendanceReportService)
    {
        $validated = $request->validate([
            'session_id' => 'required|exists:sessions_schedule,id',
            'attendance_date' => 'required|date',
        ]);

        $session = SessionSchedule::query()->findOrFail($validated['session_id']);
        $attendanceDate = Carbon::parse($validated['attendance_date'], config('services.zoom.timezone', 'Asia/Kolkata'))->startOfDay();

        try {
            $importedEvents = $zoomAttendanceReportService->resyncSessionForDate($session, $attendanceDate);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('admin.attendance.index', [
                    'session' => $session->id,
                    'date_from' => $attendanceDate->toDateString(),
                ])
                ->withErrors(['attendance_sync' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.attendance.index', [
                'session' => $session->id,
                'date_from' => $attendanceDate->toDateString(),
            ])
            ->with('success', 'Attendance resynced successfully. Imported ' . $importedEvents . ' Zoom attendance event(s).');
    }

}

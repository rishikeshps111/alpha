<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\PrepareSessionZoomLinks;
use App\Models\SessionSchedule;
use App\Models\SessionZoomRegistrant;
use App\Models\PrimeMeeting;
use App\Models\SessionAttendanceCheckpoint;
use App\Models\MorningMeeting;
use App\Models\GeneralSetting;
use App\Services\ZoomSessionService;
use App\Support\AttendanceStatusCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SessionScheduleController extends Controller
{
    public function index(Request $request)
    {
        $sessionType = $this->sessionType($request);
        $entries = $request->get('entries', 10);
        $query = $this->queryForType($sessionType);

        if ($request->filled('search')) {
            $query->where('session_name', 'LIKE', '%' . $request->search . '%');
        }

        $sessions = $query->orderBy('id', 'desc')->paginate($entries);
        $viewData = $this->viewData($sessionType);
        if ($sessionType === 'training') {
            $viewData['zoomMeetingLinkVisible'] = GeneralSetting::first()?->zoom_meeting_link ?? true;
        }

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.sessions.index', array_merge($viewData, compact('sessions')))->render(),
            ]);
        }

        return view('admin.sessions.index', array_merge($viewData, compact('sessions')));
    }

    public function create(Request $request)
    {
        return view('admin.sessions.create', $this->viewData($this->sessionType($request)));
    }

    public function store(Request $request, ZoomSessionService $zoomSessionService)
    {
        $sessionType = $this->sessionType($request);
        $request->validate($this->validationRules($sessionType));

        if ($sessionType === 'training') {
            $this->validateMinimumAttendanceMinutes($request);
        }

        $session = SessionSchedule::create($this->payload($request, $sessionType));

        if ($sessionType === 'training') {
            try {
                $zoomSessionService->syncMeeting($session);
            } catch (RuntimeException $exception) {
                $session->delete();

                return back()->withInput()->withErrors([
                    'zoom' => $exception->getMessage(),
                ]);
            }
        }

        if ($session->status && $session->zoom_meeting_id) {
            PrepareSessionZoomLinks::dispatch($session->id);
        }

        return redirect()->route($this->routeName($sessionType, 'index'))->with('success', $this->pageLabel($sessionType) . ' created successfully.');
    }

    public function edit(Request $request, $id)
    {
        $sessionType = $this->sessionType($request);
        $session = $this->queryForType($sessionType)->findOrFail($id);

        return view('admin.sessions.edit', array_merge($this->viewData($sessionType), compact('session')));
    }

    public function urls(Request $request, $id)
    {
        $sessionType = $this->sessionType($request);
        $session = $this->queryForType($sessionType)->findOrFail($id);
        $registrants = SessionZoomRegistrant::query()
            ->with('user')
            ->where('session_id', $session->id)
            ->orderBy('email')
            ->get();

        return view('admin.sessions.urls', array_merge($this->viewData($sessionType), compact('session', 'registrants')));
    }

    public function update(Request $request, $id, ZoomSessionService $zoomSessionService)
    {
        $sessionType = $this->sessionType($request);
        $request->validate($this->validationRules($sessionType));

        if ($sessionType === 'training') {
            $this->validateMinimumAttendanceMinutes($request);
        }

        $session = $this->queryForType($sessionType)->findOrFail($id);
        $session->update($this->payload($request, $sessionType));

        if ($sessionType === 'training') {
            try {
                $zoomSessionService->syncMeeting($session);
            } catch (RuntimeException $exception) {
                return back()->withInput()->withErrors([
                    'zoom' => $exception->getMessage(),
                ]);
            }
        }

        if ($session->status && $session->zoom_meeting_id) {
            PrepareSessionZoomLinks::dispatch($session->id);
        }

        return redirect()->route($this->routeName($sessionType, 'index'))->with('success', $this->pageLabel($sessionType) . ' updated successfully.');
    }

    public function destroy(Request $request, $id, ZoomSessionService $zoomSessionService)
    {
        $sessionType = $this->sessionType($request);
        $session = $this->queryForType($sessionType)->findOrFail($id);

        $zoomError = null;
        if ($session->zoom_meeting_id) {
            try {
                $zoomSessionService->deleteMeeting($session);
            } catch (RuntimeException $exception) {
                // Log the Zoom error but continue with local deletion
                $zoomError = $exception->getMessage();
            }
        }

        $session->delete();

        $successMessage = $this->pageLabel($sessionType) . ' deleted successfully.';
        if ($zoomError) {
            $successMessage .= ' (Note: Zoom meeting deletion failed - ' . $zoomError . ')';
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => $successMessage,
            ]);
        }

        $redirectUrl = route($this->routeName($sessionType, 'index'));
        return redirect($redirectUrl)->with('success', $successMessage);
    }

    public function apiIndex(Request $request)
    {
        $sessions = $this->queryForType('discussion')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('session_name', 'like', '%' . $request->search . '%');
            })
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Discussion sessions fetched successfully.',
            'total' => $sessions->count(),
            'data' => $sessions->map(fn (SessionSchedule $session) => $this->transformDiscussionSession($session)),
        ]);
    }

    public function apiStore(Request $request)
    {
        $request->validate($this->validationRules('discussion'));

        $session = SessionSchedule::create($this->payload($request, 'discussion'));

        return response()->json([
            'status' => true,
            'message' => 'Discussion session created successfully.',
            'data' => $this->transformDiscussionSession($session),
        ]);
    }

    public function apiShow($id)
    {
        $session = $this->queryForType('discussion')->find($id);

        if (!$session) {
            return response()->json([
                'status' => false,
                'message' => 'Discussion session not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Discussion session fetched successfully.',
            'data' => $this->transformDiscussionSession($session),
        ]);
    }

    public function apiUpdate(Request $request, $id)
    {
        $request->validate($this->validationRules('discussion'));

        $session = $this->queryForType('discussion')->find($id);

        if (!$session) {
            return response()->json([
                'status' => false,
                'message' => 'Discussion session not found.',
            ], 404);
        }

        $session->update($this->payload($request, 'discussion'));

        return response()->json([
            'status' => true,
            'message' => 'Discussion session updated successfully.',
            'data' => $this->transformDiscussionSession($session->fresh()),
        ]);
    }

    public function apiDestroy($id)
    {
        $session = $this->queryForType('discussion')->find($id);

        if (!$session) {
            return response()->json([
                'status' => false,
                'message' => 'Discussion session not found.',
            ], 404);
        }

        $session->delete();

        return response()->json([
            'status' => true,
            'message' => 'Discussion session deleted successfully.',
        ]);
    }

    private function sessionType(Request $request): string
    {
        $sessionType = (string) $request->route('sessionType', 'training');

        return $sessionType === 'discussion' ? 'discussion' : 'training';
    }

    private function queryForType(string $sessionType)
    {
        return SessionSchedule::query()->where('session_type', $sessionType);
    }

    private function validationRules(string $sessionType): array
    {
        $rules = [
            'session_name' => 'required|string|max:255',
            'to_time' => 'required',
            'from_time' => 'required',
            'day' => 'required|array|min:1',
            'day.*' => 'required|string',
            'remarks' => 'nullable|string',
            'status' => 'nullable|in:0,1',
        ];

        if ($sessionType === 'training') {
            $rules['min_attendance_minutes'] = 'required|integer|min:0';
        } else {
            $rules['zoom_link'] = 'nullable|string|max:255';
        }

        return $rules;
    }

    private function payload(Request $request, string $sessionType): array
    {
        $payload = [
            'session_name' => $request->session_name,
            'session_type' => $sessionType,
            'to_time' => $request->to_time,
            'from_time' => $request->from_time,
            'min_attendance_minutes' => $sessionType === 'training' ? (int) $request->min_attendance_minutes : 0,
            'zoom_link' => $sessionType === 'discussion' ? (string) $request->zoom_link : '',
            'status' => $request->status ? 1 : 0,
            'remarks' => $request->remarks,
            'day' => $request->day,
        ];

        if ($sessionType === 'discussion') {
            $payload['zoom_meeting_id'] = null;
            $payload['zoom_start_url'] = null;
            $payload['zoom_join_url'] = null;
        }

        return $payload;
    }

    private function viewData(string $sessionType): array
    {
        return [
            'sessionType' => $sessionType,
            'pageLabel' => $this->pageLabel($sessionType),
            'routePrefix' => $this->routeName($sessionType),
            'showMinAttendance' => $sessionType === 'training',
            'showZoomUrls' => $sessionType === 'training',
        ];
    }

    private function routeName(string $sessionType, ?string $action = null): string
    {
        $prefix = $sessionType === 'discussion' ? 'admin.discussion-sessions' : 'admin.sessions';

        return $action ? $prefix . '.' . $action : $prefix;
    }

    private function pageLabel(string $sessionType): string
    {
        return $sessionType === 'discussion' ? 'Discussion Session Setup' : 'Training Session Setup';
    }

    private function validateMinimumAttendanceMinutes(Request $request): void
    {
        $durationMinutes = AttendanceStatusCalculator::sessionDurationMinutes($request->from_time, $request->to_time);

        if ($durationMinutes <= 0) {
            throw ValidationException::withMessages([
                'to_time' => 'Session end time must be after start time.',
            ]);
        }

        if ((int) $request->min_attendance_minutes > $durationMinutes) {
            throw ValidationException::withMessages([
                'min_attendance_minutes' => 'Minimum attendance minutes cannot exceed the session duration of ' . $durationMinutes . ' minutes.',
            ]);
        }
    }

    private function transformDiscussionSession(SessionSchedule $session): array
    {
        return [
            'id' => $session->id,
            'session_name' => $session->session_name,
            'session_type' => $session->session_type,
            'from_time' => $session->from_time,
            'from_time_12h' => Carbon::parse($session->from_time)->format('h:i A'),
            'to_time' => $session->to_time,
            'to_time_12h' => Carbon::parse($session->to_time)->format('h:i A'),
            'day' => $session->day ?? [],
            'zoom_link' => $session->zoom_link,
            'remarks' => $session->remarks,
            'status' => (int) $session->status,
            'created_at' => $session->created_at?->format('d-m-Y h:i A'),
            'updated_at' => $session->updated_at?->format('d-m-Y h:i A'),
        ];
    }

    public function primeMeeting()
    {
        $meeting = PrimeMeeting::getGeneral();
        return view('admin.sessions.prime_meeting', compact('meeting'));
    }

    public function primeMeetingAttendance(Request $request)
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = $data['date'] ?? now('Asia/Kolkata')->toDateString();
        $meeting = PrimeMeeting::getGeneral();
        $checkpointTimes = $meeting
            ? app(\App\Services\SessionCheckpointService::class)->timesFor($meeting)
            : [];

        $rows = collect();
        if ($meeting) {
            $rows = SessionAttendanceCheckpoint::query()
                ->with('user:id,name,distributor_id,phone,mobile_no')
                ->where('prime_meeting_id', $meeting->id)
                ->whereDate('occurrence_date', $date)
                ->orderBy('clicked_at')
                ->get()
                ->groupBy('user_id')
                ->map(function ($checkpoints) {
                    $byTime = $checkpoints->keyBy(fn ($checkpoint) => substr((string) $checkpoint->checkpoint_time, 0, 5));
                    $user = $checkpoints->first()->user;

                    return (object) [
                        'name' => $user?->name ?? 'Deleted user',
                        'distributor_id' => $user?->distributor_id ?? '—',
                        'phone' => $user?->phone ?: ($user?->mobile_no ?? '—'),
                        'completed_times' => $byTime->keys()->all(),
                        'percentage' => (int) $checkpoints->max('percentage'),
                        'last_clicked_at' => $checkpoints->max('clicked_at'),
                    ];
                })
                ->sortBy('name')
                ->values();
            $checkpointTimes = collect($checkpointTimes)
                ->merge($rows->flatMap(fn ($row) => $row->completed_times))
                ->unique()->sort()->values()->all();
        }

        return view('admin.sessions.prime_meeting_attendance', compact('date', 'meeting', 'checkpointTimes', 'rows'));
    }

    public function savePrimeMeeting(Request $request)
    {
        $data = $request->validate([
            'zoom_link' => 'required|string|url|max:255',
            'meeting_time' => 'required|date_format:H:i',
            'animation_start_time' => 'nullable|date_format:H:i',
            'attendance_checkpoint_times' => 'nullable|array|max:1',
            'attendance_checkpoint_times.*' => 'nullable|date_format:H:i',
        ]);
        $data['attendance_checkpoint_times'] = $this->primeCheckpointTimes($data['attendance_checkpoint_times'] ?? []);
        $meeting = PrimeMeeting::getGeneral();
        if ($meeting) $meeting->update($data);
        else PrimeMeeting::create($data + ['is_general' => true]);
        return redirect()->route('admin.sessions.prime-meeting')->with('success', 'Prime Meeting Settings updated successfully.');
    }

    private function primeCheckpointTimes(array $times): ?array
    {
        $times = collect($times)->filter()->map(fn ($time) => Carbon::createFromFormat('H:i', $time)->format('H:i'))
            ->unique()->sort()->values()->all();

        return $times ?: null;
    }

    public function updateGeneralPrimeMeetingStatus(Request $request)
    {
        $meeting = PrimeMeeting::getGeneral();

        if (!$meeting) {
            return redirect()->route('admin.sessions.prime-meeting')
                ->with('error', 'Create the Prime Meeting settings before changing its status.');
        }

        $meeting->update(['status' => $request->boolean('status')]);

        return redirect()->route('admin.sessions.prime-meeting')
            ->with('success', 'Prime Meeting status updated successfully.');
    }

    public function updateCallVisibility(Request $request, string $module)
    {
        $field = ['sessions' => 'zoom_meeting_link', 'prime' => 'prime_meeting_visible', 'user-prime' => 'user_prime_meetings_visible', 'morning' => 'morning_meetings_visible'][$module] ?? null;
        abort_unless($field, 404);
        $request->validate(['visible' => 'required|boolean']);
        $setting = GeneralSetting::firstOrCreate([], ['app_name' => config('app.name'), 'timezone' => config('app.timezone'), 'language' => 'en']);
        $setting->update([$field => $request->boolean('visible')]);
        return back()->with('success', 'App visibility updated successfully.');
    }

    public function morningMeetingLinks(Request $request)
    {
        return view('admin.sessions.morning_meeting_links');
    }

    public function morningMeetingLinksData(Request $request)
    {
        $query = MorningMeeting::with('creator', 'user')->select('morning_meetings.*');

        if ($request->filled('start_date') && $request->filled('end_date')) {
            try {
                $startDate = Carbon::createFromFormat('Y-m-d', $request->start_date)->startOfDay();
                $endDate = Carbon::createFromFormat('Y-m-d', $request->end_date)->endOfDay();
                $query->whereBetween('created_at', [$startDate, $endDate]);
            } catch (\Exception $e) {
                // Ignore parsing exceptions
            }
        }

        if ($request->filled('link_type')) {
            if ($request->link_type === 'general') {
                $query->whereNull('user_id');
            } elseif ($request->link_type === 'user') {
                $query->whereNotNull('user_id');
            }
        }

        return datatables()->of($query)
            ->addColumn('link_type', function ($row) {
                if ($row->user_id) {
                    return '<span class="badge bg-primary">User Specific</span>';
                }
                return '<span class="badge bg-secondary">General</span>';
            })
            ->addColumn('user_name', function ($row) {
                return $row->user ? $row->user->name : 'N/A';
            })
            ->addColumn('created_by_name', function ($row) {
                return $row->creator ? $row->creator->name : 'N/A';
            })
            ->editColumn('meeting_link', function ($row) {
                return '<a href="' . e($row->meeting_link) . '" target="_blank" class="text-decoration-none"><i class="fa-solid fa-link me-1"></i>' . e(substr($row->meeting_link, 0, 50)) . '...</a>';
            })
            ->editColumn('created_at', function ($row) {
                return $row->created_at ? $row->created_at->setTimezone('Asia/Kolkata')->format('d M Y h:i A') : '-';
            })
            ->addColumn('status', function ($row) {
                $checked = $row->status ? 'checked' : '';
                $label = $row->status ? 'Enabled' : 'Disabled';

                return '<form action="' . route('admin.sessions.morning-meeting-links.status', $row->id) . '" method="POST" class="d-inline">'
                    . csrf_field() . method_field('PATCH')
                    . '<input type="hidden" name="status" value="0">'
                    . '<div class="form-check form-switch mb-0">'
                    . '<input class="form-check-input" type="checkbox" name="status" value="1" ' . $checked . ' onchange="this.form.submit()">'
                    . '<span class="small ms-1">' . $label . '</span>'
                    . '</div></form>';
            })
            ->rawColumns(['meeting_link', 'link_type', 'status'])
            ->toJson();
    }

    public function updateMorningMeetingStatus(Request $request, MorningMeeting $morningMeeting)
    {
        $morningMeeting->update(['status' => $request->boolean('status')]);

        return redirect()->route('admin.sessions.morning-meeting-links')
            ->with('success', 'Special meeting link status updated successfully.');
    }
}

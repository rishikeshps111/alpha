<?php

namespace App\Http\Controllers\FollowUp;

use App\Http\Controllers\Controller;
use App\Models\FollowUpHrAssignment;
use App\Models\FollowUpHrLine;
use App\Models\FollowUpHrTeamPv;
use App\Models\FollowUpHrTeamPvMember;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HrTeamPvController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $hrId = Auth::guard('follow_up_hr')->id();
        $currentStart = now('Asia/Kolkata')->startOfMonth();
        $previousStart = $currentStart->copy()->subMonthNoOverflow();
        $currentMonthLabel = $currentStart->format('M Y');
        $previousMonthLabel = $previousStart->format('M Y');
        $records = FollowUpHrTeamPv::query()->with('line')->withSum('members as total_pv', 'pv')
            ->withSum(['members as current_month_pv' => fn ($query) => $query
                ->where('start_date', '<=', $currentStart->copy()->endOfMonth()->toDateString())
                ->where('end_date', '>=', $currentStart->toDateString())], 'pv')
            ->withSum(['members as previous_month_pv' => fn ($query) => $query
                ->where('start_date', '<=', $previousStart->copy()->endOfMonth()->toDateString())
                ->where('end_date', '>=', $previousStart->toDateString())], 'pv')
            ->where('follow_up_hr_id', $hrId)
            ->when(($filters['year'] ?? null) || ($filters['month'] ?? null), fn ($query) => $query
                ->whereHas('members', function ($members) use ($filters): void {
                    if ($year = $filters['year'] ?? null) $members->whereYear('start_date', $year);
                    if ($month = $filters['month'] ?? null) $members->whereMonth('start_date', $month);
                }))
            ->orderBy('start_date', 'desc')->orderBy('id', 'desc')->get();
        if ($request->ajax()) {
            return response()->json([
                'html' => view('follow-up.hr.partials.team-pv-cards', compact('records', 'currentMonthLabel', 'previousMonthLabel'))->render(),
            ]);
        }
        $years = FollowUpHrTeamPvMember::query()->whereHas('teamPv', fn ($query) => $query->where('follow_up_hr_id', $hrId))
            ->whereNotNull('start_date')
            ->pluck('start_date')->map(fn ($date) => substr($date, 0, 4))
            ->unique()->sortDesc()->values();
        $availableLines = FollowUpHrLine::query()->where('follow_up_hr_id', $hrId)
            ->where('status', 'Active')->withExists('teamPv')->orderBy('name')->get(['id', 'name']);
        $assignmentUsers = FollowUpHrAssignment::query()->with('user')
            ->where('follow_up_hr_id', $hrId)->get()->pluck('user')->filter()
            ->map(fn ($user) => [
                'id' => $user->id, 'name' => $user->name,
                'distributor_id' => $user->distributor_id,
                'phone' => $user->phone, 'whatsapp_no' => $user->whatsapp_no,
            ])->values();

        return view('follow-up.hr.team-pv-list', compact('records', 'years', 'availableLines', 'assignmentUsers', 'currentMonthLabel', 'previousMonthLabel'));
    }

    public function show(FollowUpHrTeamPv $teamPv)
    {
        $this->authorizeRecord($teamPv);
        $teamPv->load(['line', 'members.user']);

        return response()->json(['data' => [
            'id' => $teamPv->id, 'line_id' => $teamPv->follow_up_hr_line_id,
            'line_name' => $teamPv->line?->name,
            'rows' => $teamPv->members->map(fn ($member) => [
                'user_id' => $member->user_id, 'name' => $member->user?->name,
                'distributor_id' => $member->user?->distributor_id,
                'phone' => $member->user?->phone, 'whatsapp_no' => $member->user?->whatsapp_no,
                'pv' => $member->pv,
                'start_date' => $member->start_date?->format('Y-m-d'),
                'end_date' => $member->end_date?->format('Y-m-d'),
            ])->all(),
        ]]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedPayload($request);
        $hrId = Auth::guard('follow_up_hr')->id();
        $line = FollowUpHrLine::query()->whereKey($data['line_id'])
            ->where('follow_up_hr_id', $hrId)->where('status', 'Active')->first();
        if (! $line) {
            throw ValidationException::withMessages(['line_id' => 'Select an active line you own.']);
        }
        if ($line->teamPv()->exists()) {
            throw ValidationException::withMessages(['line_id' => 'This line already has a Team PV record. Open its card to edit it.']);
        }
        try {
            DB::transaction(function () use ($hrId, $data): void {
                $starts = array_column($data['rows'], 'start_date');
                $ends = array_column($data['rows'], 'end_date');
                $record = FollowUpHrTeamPv::create([
                    'follow_up_hr_id' => $hrId, 'follow_up_hr_line_id' => $data['line_id'],
                    'start_date' => min($starts), 'end_date' => max($ends),
                ]);
                $record->members()->createMany($data['rows']);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['line_id' => 'This line already has a Team PV record.']);
        }

        return redirect()->route('follow-up.hr.team-pv.index')->with('success', 'Team PV saved.');
    }

    public function update(Request $request, FollowUpHrTeamPv $teamPv)
    {
        $this->authorizeRecord($teamPv);
        $data = $this->validatedPayload($request, $teamPv);
        if (isset($data['line_id']) && (int) $data['line_id'] !== $teamPv->follow_up_hr_line_id) {
            throw ValidationException::withMessages(['line_id' => 'The line cannot be changed.']);
        }
        DB::transaction(function () use ($teamPv, $data): void {
            $teamPv->update([
                'start_date' => min(array_column($data['rows'], 'start_date')),
                'end_date' => max(array_column($data['rows'], 'end_date')),
            ]);
            $teamPv->members()->delete();
            $teamPv->members()->createMany($data['rows']);
        });

        return redirect()->route('follow-up.hr.team-pv.index')->with('success', 'Team PV updated.');
    }

    private function authorizeRecord(FollowUpHrTeamPv $teamPv): void
    {
        abort_unless($teamPv->follow_up_hr_id === Auth::guard('follow_up_hr')->id(), 404);
    }

    private function validatedPayload(Request $request, ?FollowUpHrTeamPv $teamPv = null): array
    {
        $data = $request->validate([
            'line_id' => [$teamPv ? 'sometimes' : 'required', 'integer'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.user_id' => ['required', 'integer', 'distinct'],
            'rows.*.start_date' => ['required', 'date_format:Y-m-d'],
            'rows.*.end_date' => ['required', 'date_format:Y-m-d'],
            'rows.*.pv' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
        ]);
        $hrId = Auth::guard('follow_up_hr')->id();
        $existingIds = $teamPv ? $teamPv->members()->pluck('user_id')->all() : [];
        $assignedIds = FollowUpHrAssignment::query()->where('follow_up_hr_id', $hrId)->pluck('user_id')->all();
        foreach ($data['rows'] as $index => $row) {
            if ($row['end_date'] < $row['start_date']) {
                throw ValidationException::withMessages([
                    'rows.'.$index.'.end_date' => 'The end date must be on or after the start date.',
                ]);
            }
            if (! in_array((int) $row['user_id'], $assignedIds, true)
                && ! in_array((int) $row['user_id'], $existingIds, true)) {
                throw ValidationException::withMessages([
                    'rows.'.$index.'.user_id' => 'Select a user from Create New ID.',
                ]);
            }
        }
        $data['rows'] = array_map(fn ($row) => [
            'user_id' => (int) $row['user_id'], 'pv' => $row['pv'],
            'start_date' => $row['start_date'], 'end_date' => $row['end_date'],
        ], array_values($data['rows']));

        return $data;
    }
}

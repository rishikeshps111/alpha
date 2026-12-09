<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LuckyDrawGame;
use App\Models\LuckyDrawParticipant;
use App\Models\LuckyDrawSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LuckyDrawController extends Controller
{
    public function settings(Request $request)
    {
        if ($request->ajax()) {
            $query = LuckyDrawGame::query()->select('lucky_draw_games.*')->withCount('schedules');
            if ($request->filled('status')) $query->where('is_enabled', $request->input('status') === 'enabled');
            return datatables()->eloquent($query)->addIndexColumn()
                ->editColumn('is_enabled', fn (LuckyDrawGame $game) => $game->is_enabled ? '<span class="badge bg-success">Enabled</span>' : '<span class="badge bg-secondary">Disabled</span>')
                ->addColumn('action', fn (LuckyDrawGame $game) => '<div class="action-btns"><button class="btn-edit lucky-game-edit" type="button" data-id="'.$game->id.'" title="Edit" aria-label="Edit game"><i class="fa-solid fa-pen-to-square"></i></button>'.($game->schedules_count ? '' : '<button class="btn-delete lucky-game-delete" type="button" data-id="'.$game->id.'" title="Delete" aria-label="Delete game"><i class="fa-solid fa-trash"></i></button>').'</div>')
                ->rawColumns(['is_enabled', 'action'])->toJson();
        }
        return view('admin.lucky-draw.settings');
    }

    public function storeGame(Request $request)
    {
        return response()->json(['message' => 'Lucky Draw game added.', 'data' => LuckyDrawGame::create($this->gameData($request))], 201);
    }

    public function showGame(LuckyDrawGame $game)
    {
        return response()->json(['data' => $game]);
    }

    public function updateGame(Request $request, LuckyDrawGame $game)
    {
        $game->update($this->gameData($request, $game));
        return response()->json(['message' => 'Lucky Draw game updated.', 'data' => $game]);
    }

    public function destroyGame(LuckyDrawGame $game)
    {
        if ($game->schedules()->exists()) return response()->json(['message' => 'This game has Lucky Draw schedules. Delete those schedules first.'], 422);
        $game->delete();
        return response()->json(['message' => 'Lucky Draw game deleted.']);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = LuckyDrawSchedule::query()->with(['game', 'winner.user'])->select('lucky_draw_schedules.*');
            if ($request->filled('game_id')) $query->where('game_id', $request->input('game_id'));
            if ($request->filled('date_from')) $query->whereDate('draw_date', '>=', $request->input('date_from'));
            if ($request->filled('date_to')) $query->whereDate('draw_date', '<=', $request->input('date_to'));
            return datatables()->eloquent($query)->addIndexColumn()
                ->addColumn('game_name', fn (LuckyDrawSchedule $schedule) => e($schedule->game?->name ?? 'Deleted game'))
                ->editColumn('draw_date', fn (LuckyDrawSchedule $schedule) => $schedule->draw_date->format('d-m-Y'))
                ->editColumn('draw_time', fn (LuckyDrawSchedule $schedule) => date('h:i A', strtotime($schedule->draw_time)))
                ->addColumn('winner', fn (LuckyDrawSchedule $schedule) => $schedule->status === 'pending' ? '<span class="badge bg-warning text-dark">Pending</span>' : ($schedule->winner ? '<span class="badge bg-success">'.e($schedule->winner->user?->name ?? 'Winner').'</span>' : '<span class="badge bg-secondary">No winner</span>'))
                ->addColumn('action', fn (LuckyDrawSchedule $schedule) => '<div class="action-btns"><button class="btn-view lucky-schedule-view" type="button" data-id="'.$schedule->id.'" title="View details" aria-label="View draw details"><i class="fa-solid fa-eye"></i></button><a class="btn-view" href="'.route('admin.lucky-draw.participants', $schedule).'" title="Participants" aria-label="Participants"><i class="fa-solid fa-users"></i></a>'.($schedule->status === 'pending' && $schedule->scheduledAt()->isFuture() ? '<button class="btn-edit lucky-schedule-edit" type="button" data-id="'.$schedule->id.'" title="Edit" aria-label="Edit draw"><i class="fa-solid fa-pen-to-square"></i></button>' : '').'<button class="btn-delete lucky-schedule-delete" type="button" data-id="'.$schedule->id.'" title="Delete" aria-label="Delete draw"><i class="fa-solid fa-trash"></i></button></div>')
                ->rawColumns(['winner', 'action'])->toJson();
        }
        return view('admin.lucky-draw.index', ['games' => LuckyDrawGame::orderBy('name')->get()]);
    }

    public function winnersHistory(Request $request)
    {
        $input = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'game_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $month = $input['month'] ?? CarbonImmutable::now('Asia/Kolkata')->format('Y-m');
        if (isset($input['date']) && substr($input['date'], 0, 7) !== $month) {
            throw ValidationException::withMessages(['date' => 'The date must be within the selected month.']);
        }

        if ($request->ajax()) {
            $firstDay = CarbonImmutable::createFromFormat('!Y-m', $month, 'Asia/Kolkata')->startOfMonth();
            $query = LuckyDrawSchedule::query()->with(['game', 'winner.user'])
                ->select('lucky_draw_schedules.*')
                ->where('status', 'completed')->whereNotNull('winner_participant_id')
                ->whereBetween('draw_date', [$firstDay->toDateString(), $firstDay->endOfMonth()->toDateString()])
                ->when(isset($input['date']), fn ($query) => $query->whereDate('draw_date', $input['date']))
                ->when(isset($input['game_id']), fn ($query) => $query->where('game_id', $input['game_id']))
                ->orderByDesc('draw_date')->orderByDesc('draw_time')->orderByDesc('id');

            return datatables()->eloquent($query)->addIndexColumn()
                ->addColumn('game_name', fn (LuckyDrawSchedule $schedule) => e($schedule->game?->name ?? 'Deleted game'))
                ->editColumn('draw_date', fn (LuckyDrawSchedule $schedule) => $schedule->draw_date->format('d-m-Y'))
                ->editColumn('draw_time', fn (LuckyDrawSchedule $schedule) => date('h:i A', strtotime($schedule->draw_time)))
                ->addColumn('winner_name', fn (LuckyDrawSchedule $schedule) => e($schedule->winner?->user?->name ?? 'Unknown user'))
                ->addColumn('distributor_id', fn (LuckyDrawSchedule $schedule) => e($schedule->winner?->user?->distributor_id ?? 'N/A'))
                ->addColumn('uploaded_file', fn (LuckyDrawSchedule $schedule) => '<div class="d-flex flex-wrap gap-2"><a class="btn btn-primary btn-sm" href="'.route('admin.lucky-draw.participants.file', [$schedule, $schedule->winner]).'" target="_blank" rel="noopener" title="View uploaded file"><i class="fa-solid fa-eye me-1"></i>View</a><a class="btn btn-success btn-sm" href="'.route('admin.lucky-draw.participants.file', [$schedule, $schedule->winner, 'download' => 1]).'" title="Download uploaded file"><i class="fa-solid fa-download me-1"></i>Download</a></div>')
                ->addColumn('action', fn (LuckyDrawSchedule $schedule) => '<a class="btn-view" href="'.route('admin.lucky-draw.participants', $schedule).'" title="View draw and participants" aria-label="View draw and participants"><i class="fa-solid fa-eye"></i></a>')
                ->rawColumns(['uploaded_file', 'action'])->toJson();
        }

        return view('admin.lucky-draw.winners-history', [
            'month' => $month,
            'games' => LuckyDrawGame::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $schedule = DB::transaction(function () use ($request) {
            LuckyDrawGame::query()->whereKey($request->input('game_id'))->lockForUpdate()->first();
            $schedule = LuckyDrawSchedule::create($this->scheduleData($request));
            $schedule->refresh();
            return $schedule;
        });
        return response()->json(['message' => 'Lucky Draw schedule added.', 'data' => $schedule], 201);
    }

    public function show(LuckyDrawSchedule $schedule)
    {
        $schedule->load(['game', 'winner.user', 'participants.user']);
        return response()->json(['data' => ['id' => $schedule->id, 'game_id' => $schedule->game_id, 'game_name' => $schedule->game?->name,
            'draw_date' => $schedule->draw_date->format('Y-m-d'), 'draw_time' => substr($schedule->draw_time, 0, 5),
            'spin_speed_degrees_per_second' => (float) $schedule->spin_speed_degrees_per_second,
            'status' => $schedule->status, 'winner' => $schedule->winner?->user?->name,
            'participants' => $schedule->participants->map(fn ($participant) => [
                'name' => $participant->user?->name, 'status' => $participant->status,
                'file_url' => route('admin.lucky-draw.participants.file', [$schedule, $participant]),
                'file_download_url' => route('admin.lucky-draw.participants.file', [$schedule, $participant, 'download' => 1]),
            ])->all(), 'participants_url' => route('admin.lucky-draw.participants', $schedule)]]);
    }

    public function participants(Request $request, LuckyDrawSchedule $schedule)
    {
        if ($request->ajax()) {
            $query = $schedule->participants()->with('user')->select('lucky_draw_participants.*');
            if ($request->filled('status')) $query->where('status', $request->input('status'));
            return datatables()->eloquent($query)->addIndexColumn()
                ->addColumn('user_name', fn (LuckyDrawParticipant $p) => e($p->user?->name ?? 'Unknown user'))
                ->addColumn('uploaded_file', fn (LuckyDrawParticipant $p) => '<div class="d-flex flex-wrap gap-2"><a class="btn btn-primary btn-sm" href="'.route('admin.lucky-draw.participants.file', [$schedule, $p]).'" target="_blank" rel="noopener" title="View uploaded file"><i class="fa-solid fa-eye me-1"></i>View</a><a class="btn btn-success btn-sm" href="'.route('admin.lucky-draw.participants.file', [$schedule, $p, 'download' => 1]).'" title="Download uploaded file"><i class="fa-solid fa-download me-1"></i>Download</a></div>')
                ->editColumn('status', fn (LuckyDrawParticipant $p) => '<span class="badge '.match ($p->status) {'approved' => 'bg-success', 'rejected' => 'bg-danger', default => 'bg-warning text-dark'}.'">'.ucfirst($p->status).'</span>')
                ->addColumn('action', fn (LuckyDrawParticipant $p) => '<div class="action-btns">'.($p->status === 'pending' && $schedule->status === 'pending' && $schedule->scheduledAt()->isFuture()
                    ? '<button class="btn-edit participant-review" data-id="'.$p->id.'" data-status="approved" title="Approve" aria-label="Approve"><i class="fa-solid fa-check"></i></button><button class="btn-delete participant-review" data-id="'.$p->id.'" data-status="rejected" title="Reject" aria-label="Reject"><i class="fa-solid fa-xmark"></i></button>' : '')
                    .((int) $schedule->winner_participant_id === $p->id ? '' : '<button class="btn-delete participant-delete" data-id="'.$p->id.'" title="Delete participant" aria-label="Delete participant"><i class="fa-solid fa-trash"></i></button>').'</div>')
                ->rawColumns(['uploaded_file', 'status', 'action'])->toJson();
        }
        return view('admin.lucky-draw.participants', ['schedule' => $schedule->load(['game', 'winner.user'])]);
    }

    public function reviewParticipant(Request $request, LuckyDrawSchedule $schedule, LuckyDrawParticipant $participant)
    {
        abort_unless($participant->schedule_id === $schedule->id, 404);
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);
        $error = DB::transaction(function () use ($schedule, $participant, $data) {
            $lockedSchedule = LuckyDrawSchedule::query()->lockForUpdate()->findOrFail($schedule->id);
            $lockedParticipant = LuckyDrawParticipant::query()->lockForUpdate()->findOrFail($participant->id);
            if ($lockedSchedule->status !== 'pending' || $lockedSchedule->scheduledAt()->lessThanOrEqualTo(CarbonImmutable::now('Asia/Kolkata'))) return 'The approval window has closed.';
            if ($lockedParticipant->status !== 'pending') return 'This entry has already been reviewed.';
            $lockedParticipant->update(['status' => $data['status'], 'reviewed_by' => auth('admin')->id(), 'reviewed_at' => now()]);
            return null;
        });
        if ($error) return response()->json(['message' => $error], 422);
        return response()->json(['message' => 'Participant '.($data['status'] === 'approved' ? 'approved.' : 'rejected.')]);
    }

    public function destroyParticipant(LuckyDrawSchedule $schedule, LuckyDrawParticipant $participant)
    {
        abort_unless($participant->schedule_id === $schedule->id, 404);
        $filePath = DB::transaction(function () use ($schedule, $participant) {
            $lockedSchedule = LuckyDrawSchedule::query()->lockForUpdate()->findOrFail($schedule->id);
            $lockedParticipant = LuckyDrawParticipant::query()->lockForUpdate()->findOrFail($participant->id);
            if ((int) $lockedSchedule->winner_participant_id === $lockedParticipant->id) {
                throw ValidationException::withMessages(['participant' => 'The winning participant cannot be deleted.']);
            }
            $filePath = $lockedParticipant->file_path;
            $lockedParticipant->delete();
            return $filePath;
        });
        if (! LuckyDrawParticipant::where('file_path', $filePath)->exists()) Storage::disk('local')->delete($filePath);
        return response()->json(['message' => 'Participant deleted.']);
    }

    public function participantFile(Request $request, LuckyDrawSchedule $schedule, LuckyDrawParticipant $participant)
    {
        abort_unless($participant->schedule_id === $schedule->id, 404);
        abort_unless(Storage::disk('local')->exists($participant->file_path), 404);
        $name = basename($participant->original_filename);
        return $request->boolean('download')
            ? Storage::disk('local')->download($participant->file_path, $name)
            : Storage::disk('local')->response($participant->file_path, $name, [], 'inline');
    }

    public function update(Request $request, LuckyDrawSchedule $schedule)
    {
        $error = DB::transaction(function () use ($request, $schedule) {
            LuckyDrawGame::query()->whereKey($request->input('game_id'))->lockForUpdate()->first();
            $locked = LuckyDrawSchedule::query()->lockForUpdate()->findOrFail($schedule->id);
            if ($locked->status !== 'pending' || $locked->scheduledAt()->lessThanOrEqualTo(CarbonImmutable::now('Asia/Kolkata'))) return 'This Lucky Draw can no longer be edited.';
            $locked->update($this->scheduleData($request, $locked));
            return null;
        });
        if ($error) return response()->json(['message' => $error], 422);
        return response()->json(['message' => 'Lucky Draw schedule updated.', 'data' => $schedule->refresh()]);
    }

    public function destroy(LuckyDrawSchedule $schedule)
    {
        $filePaths = DB::transaction(function () use ($schedule) {
            $locked = LuckyDrawSchedule::query()->lockForUpdate()->findOrFail($schedule->id);
            $filePaths = $locked->participants()->distinct()->pluck('file_path')->all();
            $locked->winner_participant_id = null;
            $locked->save();
            $locked->participants()->delete();
            $locked->delete();
            return $filePaths;
        });
        foreach ($filePaths as $filePath) {
            if (! LuckyDrawParticipant::where('file_path', $filePath)->exists()) Storage::disk('local')->delete($filePath);
        }
        return response()->json(['message' => 'Lucky Draw schedule deleted.']);
    }

    private function gameData(Request $request, ?LuckyDrawGame $game = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('lucky_draw_games', 'name')->ignore($game?->id)], 'is_enabled' => ['required', 'boolean']]);
    }

    private function scheduleData(Request $request, ?LuckyDrawSchedule $schedule = null): array
    {
        $data = $request->validate([
            'game_id' => ['required', 'integer', Rule::exists('lucky_draw_games', 'id')->where(function ($query) use ($schedule) {
                $query->where('is_enabled', true);
                if ($schedule?->game_id) $query->orWhere('id', $schedule->game_id);
            })],
            'draw_date' => ['required', 'date_format:Y-m-d'],
            'draw_time' => ['required', 'date_format:H:i'],
            'spin_speed_degrees_per_second' => ['required', 'numeric', 'between:1,360'],
        ]);
        $samePair = $schedule
            && (int) $schedule->game_id === (int) $data['game_id']
            && $schedule->draw_date->format('Y-m-d') === $data['draw_date'];
        if (! $samePair && LuckyDrawSchedule::query()->where('game_id', $data['game_id'])->whereDate('draw_date', $data['draw_date'])->exists()) {
            throw ValidationException::withMessages(['draw_date' => 'A Lucky Draw for this game is already scheduled on this date.']);
        }
        return $data;
    }
}

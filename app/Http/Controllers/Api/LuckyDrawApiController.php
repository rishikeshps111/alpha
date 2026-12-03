<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LuckyDrawGame;
use App\Models\LuckyDrawParticipant;
use App\Models\LuckyDrawSchedule;
use App\Services\LuckyDrawFinalizer;
use App\Services\LuckyDrawWheel;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LuckyDrawApiController extends Controller
{
    public function games(): JsonResponse
    {
        return response()->json(['status' => true, 'data' => LuckyDrawGame::where('is_enabled', true)->orderBy('id')->get(['id', 'name'])]);
    }

    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(['date' => ['nullable', 'date_format:Y-m-d'], 'game_id' => ['nullable', 'integer', 'min:1']]);
        $date = $input['date'] ?? CarbonImmutable::now('Asia/Kolkata')->toDateString();
        $draws = LuckyDrawSchedule::query()->whereHas('game', fn ($q) => $q->where('is_enabled', true))
            ->with(['game', 'winner.user'])->whereDate('draw_date', $date)
            ->when(isset($input['game_id']), fn ($q) => $q->where('game_id', $input['game_id']))
            ->orderBy('draw_time')->orderBy('id')->get();

        if ($draws->isEmpty()) {
            return response()->json(['status' => false, 'message' => 'No lucky draws',
                'date' => $date, 'timezone' => 'Asia/Kolkata', 'data' => []], 404);
        }

        return response()->json(['status' => true, 'message' => 'Lucky Draws fetched successfully.',
            'date' => $date, 'timezone' => 'Asia/Kolkata', 'data' => $draws->map(fn ($draw) => $this->drawData($draw, $request))->all()]);
    }

    public function show(Request $request, LuckyDrawSchedule $schedule): JsonResponse
    {
        $schedule->load(['game', 'winner.user']);
        return response()->json(['status' => true, 'data' => $this->drawData($schedule, $request)]);
    }

    public function enter(Request $request, LuckyDrawSchedule $schedule): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120']]);
        $user = $request->user();
        $now = CarbonImmutable::now('Asia/Kolkata');
        $path = null;
        try {
            $participant = DB::transaction(function () use ($request, $schedule, $user, $now, &$path) {
                $draw = LuckyDrawSchedule::query()->lockForUpdate()->findOrFail($schedule->id);
                if (! $draw->game()->where('is_enabled', true)->exists() || $draw->status !== 'pending' || $draw->scheduledAt()->lessThanOrEqualTo($now)) {
                    throw ValidationException::withMessages(['draw' => 'This Lucky Draw is closed for entries.']);
                }
                if ($draw->participants()->where('user_id', $user->id)->exists()) {
                    throw ValidationException::withMessages(['draw' => 'You have already entered this Lucky Draw.']);
                }
                $path = $request->file('file')->store('lucky-draw/'.$draw->id, 'local');
                if (! $path) throw ValidationException::withMessages(['file' => 'Unable to save the uploaded file.']);
                return $draw->participants()->create(['user_id' => $user->id, 'file_path' => $path,
                    'original_filename' => $request->file('file')->getClientOriginalName(), 'status' => 'pending']);
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw ValidationException::withMessages(['draw' => 'You have already entered this Lucky Draw.']);
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }

        return response()->json(['status' => true, 'message' => 'Entry submitted for admin approval.', 'data' => [
            'id' => $participant->id, 'schedule_id' => $schedule->id, 'user_id' => $user->id,
            'name' => $user->name, 'distributor_id' => $user->distributor_id, 'approval_status' => $participant->status,
        ]], 201);
    }

    public function wheel(Request $request, LuckyDrawSchedule $schedule, LuckyDrawFinalizer $finalizer, LuckyDrawWheel $wheel): JsonResponse
    {
        $now = CarbonImmutable::now('Asia/Kolkata');
        $schedule = $finalizer->finalize($schedule->id, $now)->load('winner.user');
        $data = ['schedule_id' => $schedule->id, 'status' => $schedule->status,
            'draw_at' => $schedule->scheduledAt()->toIso8601String(), 'server_now' => $now->format('Y-m-d\TH:i:s.vP'),
            'timezone' => 'Asia/Kolkata',
            'rotation_speed_degrees_per_second' => LuckyDrawWheel::SPEED_DEGREES_PER_SECOND,
            'angle_convention' => 'Degrees clockwise; segment 0 starts centered at the right-side arrow.'];
        if ($schedule->status === 'pending') {
            $data += ['segments' => $wheel->segments($schedule), 'current_angle_degrees' => $wheel->angleAt($schedule, $now),
                'winner' => null, 'winning_segment_index' => null, 'stop_angle_degrees' => null];
        }
        if ($schedule->status !== 'pending') {
            $data += ['segments' => $schedule->wheel_segments ?? [], 'winner' => $this->winnerData($schedule),
                'winning_segment_index' => $schedule->winning_segment_index,
                'stop_angle_degrees' => $schedule->stop_angle_degrees === null ? null : (float) $schedule->stop_angle_degrees,
                'finalized_at' => $schedule->finalized_at?->toIso8601String()];
        }
        return response()->json(['status' => true, 'data' => $data]);
    }

    private function drawData(LuckyDrawSchedule $schedule, Request $request): array
    {
        $entry = LuckyDrawParticipant::query()->where('schedule_id', $schedule->id)->where('user_id', $request->user()->id)->first();
        return ['id' => $schedule->id, 'game_id' => $schedule->game_id, 'game_name' => $schedule->game->name,
            'draw_date' => $schedule->draw_date->format('Y-m-d'), 'draw_time' => substr($schedule->draw_time, 0, 5),
            'draw_at' => $schedule->scheduledAt()->toIso8601String(), 'status' => $schedule->status,
            'entry_status' => $entry?->status, 'winner' => $this->winnerData($schedule)];
    }

    private function winnerData(LuckyDrawSchedule $schedule): ?array
    {
        if (! $schedule->winner) return null;
        return ['participant_id' => $schedule->winner->id, 'user_id' => $schedule->winner->user_id,
            'name' => $schedule->winner->user?->name, 'distributor_id' => $schedule->winner->user?->distributor_id];
    }
}

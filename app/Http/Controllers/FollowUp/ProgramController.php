<?php

namespace App\Http\Controllers\FollowUp;

use App\Http\Controllers\Controller;
use App\Models\FollowUpFile;
use App\Models\FollowUpHrAssignment;
use App\Models\FollowUpPasscode;
use App\Models\FollowUpProgramCompletion;
use App\Models\FollowUpProgramEnrollment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProgramController extends Controller
{
    private function assignment(): FollowUpHrAssignment
    {
        $assignment = FollowUpHrAssignment::query()->with(['user', 'hr.user', 'enrollment.completions'])
            ->whereKey(request()->session()->get('follow_up_program_assignment_id'))
            ->where('user_id', request()->session()->get('follow_up_program_user_id'))->firstOrFail();
        if (! $assignment->is_active) {
            request()->session()->forget(['follow_up_program_assignment_id', 'follow_up_program_user_id']);
            throw new HttpResponseException(redirect()->route('follow-up.program.index'));
        }

        return $assignment;
    }

    public function index()
    {
        if (! request()->session()->has('follow_up_program_assignment_id')) {
            return $this->screen('entry');
        }
        if (! FollowUpHrAssignment::query()->whereKey(request()->session()->get('follow_up_program_assignment_id'))
            ->where('user_id', request()->session()->get('follow_up_program_user_id'))->where('is_active', true)->exists()) {
            request()->session()->forget(['follow_up_program_assignment_id', 'follow_up_program_user_id']);
            return $this->screen('entry');
        }
        $assignment = $this->assignment();
        $enrollment = $assignment->enrollment;
        if (! $enrollment) return $this->screen('intro', $assignment);
        $nextDay = $enrollment->completions->count() + 1;
        return $nextDay > 9
            ? redirect()->route('follow-up.program.finished')
            : $this->screen('welcome', $assignment, $nextDay);
    }

    public function lookup(Request $request)
    {
        $data = $request->validate(['distributor_id' => ['required', 'string', 'max:255']]);
        $key = 'follow-up-program-entry:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['distributor_id' => 'Too many attempts. Try again later.']);
        }
        $assignment = FollowUpHrAssignment::query()
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query->where('distributor_id', $data['distributor_id']))
            ->whereHas('hr')->first();
        if (! $assignment) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['distributor_id' => 'This Distributor ID is not registered for the program.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('follow_up_program_assignment_id', $assignment->id);
        $request->session()->put('follow_up_program_user_id', $assignment->user_id);
        return redirect()->route('follow-up.program.index');
    }

    public function join()
    {
        $assignment = $this->assignment();
        FollowUpProgramEnrollment::firstOrCreate(['follow_up_hr_assignment_id' => $assignment->id]);
        return redirect()->route('follow-up.program.index');
    }

    public function verify()
    {
        $assignment = $this->assignment();
        abort_unless($assignment->enrollment, 403);
        $day = $assignment->enrollment->completions->count() + 1;
        if ($day > 9) return redirect()->route('follow-up.program.finished');
        return $this->screen('verify', $assignment, $day);
    }

    public function complete(Request $request)
    {
        $assignment = $this->assignment();
        $enrollment = $assignment->enrollment;
        abort_unless($enrollment, 403);
        $data = $request->validate([
            'day' => ['required', 'integer', 'between:1,9'],
            'passcode' => ['required', 'string', 'max:255'],
        ]);
        $submittedDay = (int) $data['day'];
        $day = $enrollment->completions->count() + 1;
        if ($submittedDay < $day && $enrollment->completions->contains('day', $submittedDay)) {
            return redirect()->route('follow-up.program.completion', $submittedDay);
        }
        if ($day > 9) return redirect()->route('follow-up.program.finished');
        if ($submittedDay !== $day) {
            throw ValidationException::withMessages(['passcode' => 'Complete the current day first.']);
        }
        $key = 'follow-up-program:'.$request->ip().':'.$assignment->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['passcode' => 'Too many attempts. Try again later.']);
        }
        $expected = $assignment->passcode;
        $shared = FollowUpPasscode::where('key', 'shared')->first()?->passcode;
        if (! (($expected && hash_equals($expected, $data['passcode']))
            || ($shared && hash_equals($shared, $data['passcode'])))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['passcode' => 'Invalid passcode.']);
        }
        RateLimiter::clear($key);
        try {
            DB::transaction(function () use ($assignment, $enrollment, $day): void {
                $enrollment->completions()->create(['day' => $day, 'share_token' => Str::random(48)]);
                if ($day === 9) {
                    $assignment->user()->where('status', 'Inactive')->update(['status' => 'Active']);
                }
            });
        } catch (UniqueConstraintViolationException) {
            // A repeated submission must not advance another day.
        }
        return redirect()->route('follow-up.program.completion', $day);
    }

    public function completion(int $day)
    {
        abort_unless($day >= 1 && $day <= 9, 404);
        $assignment = $this->assignment();
        $completion = $assignment->enrollment?->completions->firstWhere('day', $day);
        abort_unless($completion, 404);
        $latestMark = $assignment->latestMark();
        $latestFile = $day < 9 ? FollowUpFile::latest('id')->first() : null;
        return $this->screen($day === 9 ? 'day9' : 'completion', $assignment, $day, $completion, $latestFile, $latestMark);
    }

    public function finished()
    {
        $assignment = $this->assignment();
        abort_unless($assignment->enrollment?->completions->contains('day', 9), 403);
        return $this->screen('finished', $assignment);
    }

    public function download()
    {
        $assignment = $this->assignment();
        abort_unless($assignment->enrollment?->completions->isNotEmpty(), 403);
        $file = FollowUpFile::latest('id')->firstOrFail();
        abort_unless(Storage::disk('local')->exists($file->file_path), 404);
        return Storage::disk('local')->download($file->file_path, basename($file->original_filename));
    }

    public function share(string $token)
    {
        $completion = FollowUpProgramCompletion::with('enrollment.assignment')
            ->where('share_token', $token)->firstOrFail();
        return view('follow-up.program.share', ['day' => $completion->day,
            'latestMark' => $completion->enrollment?->assignment?->latestMark()]);
    }

    public function shareCurrent(Request $request)
    {
        if (! $request->session()->has('follow_up_program_assignment_id')) {
            return redirect()->route('follow-up.program.index');
        }
        $completion = $this->assignment()->enrollment?->completions->sortByDesc('day')->first();
        return $completion
            ? redirect()->route('follow-up.program.share', $completion->share_token)
            : redirect()->route('follow-up.program.index');
    }

    private function screen(string $screen, ?FollowUpHrAssignment $assignment = null, ?int $day = null,
        ?FollowUpProgramCompletion $completion = null, ?FollowUpFile $latestFile = null, ?int $latestMark = null)
    {
        return view('follow-up.program.screen', compact('screen', 'assignment', 'day', 'completion', 'latestFile', 'latestMark'));
    }
}

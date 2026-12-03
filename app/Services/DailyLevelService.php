<?php

namespace App\Services;

use App\Models\DailyLevel;
use App\Models\DailyLevelAttempt;
use App\Models\User;
use App\Models\SessionSetting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class DailyLevelService
{
    public const TIMEZONE = 'Asia/Kolkata';

    public function current(User $user, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now(self::TIMEZONE);
        $last = DailyLevelAttempt::where('user_id', $user->id)->orderByDesc('attempt_date')->first();
        $completedToday = $last && $last->attempt_date === $now->toDateString();
        $nextNumber = $last ? ($last->passed ? ($last->level_number % 365) + 1 : $last->level_number) : 1;
        $number = $completedToday ? $last->level_number : $nextNumber;
        $level = DailyLevel::where('number', $number)->first();
        $ready = $level && $level->is_active && count($level->questions ?? []) === 10;
        $opensAt = $this->opensAt($now);
        $withinDailyWindow = $now->gte($opensAt);
        $available = $ready && !$completedToday && $withinDailyWindow;

        return [
            'title' => 'Crown Attendance',
            'availability_reason' => match (true) {
                $completedToday => 'already_submitted',
                !$ready => 'unpublished',
                !$withinDailyWindow => 'opens_later',
                default => 'available',
            },
            'timezone' => self::TIMEZONE,
            'server_time' => $now->toIso8601String(),
            'level' => $number,
            'day' => $number,
            'scoring_version' => 2,
            'experience_days' => DailyLevelAttempt::where('user_id', $user->id)->count(),
            'completed_cycles' => DailyLevelAttempt::where('user_id', $user->id)->where('level_number', 365)->where('passed', true)->count(),
            'completed_today' => (bool) $completedToday,
            'available' => $available,
            'daily_opens_at' => $opensAt->format('H:i:s'),
            'passing_mark' => null,
            'completion_rule' => 'Any Yes answer to questions 8, 9 or 10 completes the day.',
            'experience_status' => $last?->experience_status,
            'experience_score' => $last?->experience_score,
            'next_level' => $nextNumber,
            'next_day' => $nextNumber,
            'next_available_at' => $completedToday ? $opensAt->addDay()->toIso8601String() : ($ready ? $opensAt->toIso8601String() : null),
            'message' => $completedToday ? 'Today\'s attempt is complete. Return tomorrow at '.$opensAt->format('g:i A').'.' : ($ready ? ($withinDailyWindow ? 'Day available.' : 'Wait until '.$opensAt->format('g:i A').'.') : 'This day has not been published by the administrator.'),
            'questions' => $available ? collect($level->questions)->map(fn ($q, $i) => ['id' => $i + 1, 'text' => $q['text'], 'type' => 'yes_no', 'purpose' => $i < 7 ? 'experience' : 'day_completion'])->values()->all() : [],
            'last_attempt' => $last ? $this->result($last) : null,
        ];
    }

    public function submit(User $user, int $number, array $answers): array
    {
        return DB::transaction(function () use ($user, $number, $answers) {
            // Serialize submissions for this user, including requests spanning a date boundary.
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $now = CarbonImmutable::now(self::TIMEZONE);
            $state = $this->current($user, $now);
            if ($state['completed_today']) {
                abort(409, 'You have already completed today\'s attempt.');
            }
            abort_if($now->lt($this->opensAt($now)), 409, 'Crown Attendance is not available yet.');
            if ($state['level'] !== $number) {
                throw ValidationException::withMessages(['level' => 'Submit only your currently available day.']);
            }
            $level = DailyLevel::where('number', $number)->lockForUpdate()->firstOrFail();
            if (! $level->is_active || count($level->questions ?? []) !== 10) {
                abort(409, 'This day is not available yet.');
            }
            $byId = collect($answers)->keyBy('question_id');
            if ($byId->count() !== 10 || array_diff(range(1, 10), $byId->keys()->all())) {
                throw ValidationException::withMessages(['answers' => 'Answer each of the ten questions exactly once.']);
            }
            $grading = app(QuizScoringService::class)->grade($answers);
            $experienceScore = $grading['experience_score'];
            $dayComplete = $grading['passed'];
            $experienceStatus = $grading['experience_status'];
            $score = $grading['score'];
            $attempt = DailyLevelAttempt::create([
                'user_id' => $user->id, 'daily_level_id' => $level->id, 'level_number' => $number,
                'attempt_date' => $now->toDateString(),
                'questions' => $level->questions, 'answers' => $byId->sortKeys()->values()->all(),
                'score' => $score, 'passing_mark' => $level->passing_mark, 'passed' => $dayComplete,
                'experience_score' => $experienceScore, 'experience_status' => $experienceStatus, 'scoring_version' => 2,
            ]);

            return ['attempt' => $this->result($attempt), 'progress' => $this->current($user, $now)];
        });
    }

    public function result(DailyLevelAttempt $attempt): array
    {
        return array_merge($attempt->only(['id', 'level_number', 'attempt_date', 'score', 'passing_mark', 'passed', 'created_at', 'experience_score', 'experience_status', 'scoring_version']), ['day' => $attempt->level_number, 'day_completed' => (bool) $attempt->passed]);
    }

    public function opensAt(CarbonImmutable $now): CarbonImmutable
    {
        $time = $this->environmentOpenTime();
        if ($time === null && Schema::hasColumn('session_settings', 'crown_attendance_open_time')) {
            $time = SessionSetting::query()->value('crown_attendance_open_time');
        }

        return $now->setTimeFromTimeString($time ?: '21:30:00');
    }

    public function environmentOpenTime(): ?string
    {
        $time = config('app.crown_attendance_open_time');

        return is_string($time) && preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $time) === 1
            ? $time
            : null;
    }
}

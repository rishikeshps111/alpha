<?php
namespace App\Services;
use App\Models\DailyLevelAttempt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
class QuizReportService
{
    public const SUBMISSION_MESSAGE = 'Your Crown Attendance was submitted successfully.';

    public function daily(User $user, ?string $date): ?array
    {
        $date ??= CarbonImmutable::now(DailyLevelService::TIMEZONE)->toDateString();
        $attempt = DailyLevelAttempt::where('user_id', $user->id)->where('attempt_date', $date)->first();

        return $attempt ? $this->receipt($user, app(DailyLevelService::class)->result($attempt)) : null;
    }

    public function receipt(User $user, array $attempt): array
    {
        $submittedAt = CarbonImmutable::parse($attempt['created_at'])->timezone(DailyLevelService::TIMEZONE);

        return [
            'title' => 'Crown Attendance',
            'user' => $this->profile($user),
            'day' => $attempt['day'],
            'date' => $attempt['attempt_date'],
            'submitted_at' => $submittedAt->toIso8601String(),
            'experience_status' => $attempt['experience_status'],
            'message' => self::SUBMISSION_MESSAGE,
            'download_url' => url('/api/daily-days/reports/download').'?'.http_build_query([
                'period' => 'day', 'date' => $attempt['attempt_date'],
            ]),
        ];
    }

    private function profile(User $user): array
    {
        return [
            'name' => $user->name,
            'mode' => [1 => 'LM', 2 => 'TM', 3 => 'DM'][$user->skill_level_id] ?? null,
            'profile_image' => $user->profile_image ? asset($user->profile_image) : null,
        ];
    }

    public function forUser(User $user, ?string $weekEnding = null): array
    {
        $now = CarbonImmutable::now('Asia/Kolkata');
        // A weekly report becomes available at 7:00 AM each Wednesday.  Its
        // seven-day period runs from the previous Wednesday 7:00 AM through
        // the current Wednesday 6:59:59 AM, so early Wednesday activity is
        // included before the report is generated.
        $thisWednesdayAtSeven = $now->startOfWeek(CarbonImmutable::WEDNESDAY)->setTime(7, 0);
        $availableAt = $weekEnding
            ? CarbonImmutable::parse($weekEnding, 'Asia/Kolkata')->startOfDay()->setTime(7, 0)
            : ($now->gte($thisWednesdayAtSeven) ? $thisWednesdayAtSeven : $thisWednesdayAtSeven->subWeek());
        $end = $availableAt->subSecond();
        abort_if($availableAt->dayOfWeek !== CarbonImmutable::WEDNESDAY || $availableAt->gt($now), 422, 'Select a completed Wednesday 7:00 AM report (IST).');
        $start = $availableAt->subWeek();
        $all = DailyLevelAttempt::where('user_id', $user->id)->orderBy('attempt_date')->get();
        $weekly = $all->filter(fn ($attempt) => $attempt->created_at && $attempt->created_at->timezone('Asia/Kolkata')->betweenIncluded($start, $end))->values();
        $monthStart = $now->startOfMonth();
        $monthly = $all->filter(fn ($attempt) => $attempt->attempt_date >= $monthStart->toDateString() && $attempt->attempt_date <= $now->toDateString())->values();
        $throughReport = $all->filter(fn ($attempt) => $attempt->created_at && $attempt->created_at->lte($end));
        $passed = $throughReport->where('passed', true)->count();
        $rows = [];
        for ($day = $start; $day->lt($availableAt); $day = $day->addDay()) {
            $next = $day->addDay();
            $latest = $weekly->filter(fn ($attempt) => $attempt->created_at->gte($day) && $attempt->created_at->lt($next))
                ->sortBy('created_at')->last();
            $rows[] = ['date' => $day->toDateString(), 'submitted' => $latest !== null, 'experience_status' => $latest?->experience_status];
        }
        return [
            'timezone' => 'Asia/Kolkata', 'week_starts_at' => $start->toIso8601String(),
            'week_ends_at' => $end->toIso8601String(), 'available_at' => $availableAt->toIso8601String(),
            'weekly' => array_merge($this->summarize($weekly), $this->periodSummary($weekly, $start, $end, 7)),
            'monthly' => array_merge($this->summarize($monthly), $this->periodSummary($monthly, $monthStart, $now, $now->day)),
            'overall' => $this->summarize($all),
            'daily_results' => $weekly->map(fn ($attempt) => app(DailyLevelService::class)->result($attempt))->all(),
            'user' => $this->profile($user),
            'weekly_rows' => $rows,
            'overall_experience_status' => $throughReport->isEmpty() ? null
                : $this->periodSummary($throughReport, $start, $end, $throughReport->count())['experience_status'],
            'completed_days' => $passed ? (($passed - 1) % 365) + 1 : 0,
            'total_days' => 365,
        ];
    }
    private function periodSummary(Collection $attempts, CarbonImmutable $start, CarbonImmutable $end, int $divisor): array
    {
        $total = (int) $attempts->sum('experience_score');
        // Classify the unrounded average, so display rounding never promotes a status.
        $status = $total >= 7 * $divisor ? 'High' : ($total >= 5 * $divisor ? 'Moderate' : 'Low Tracking');
        return ['period' => $start->format('d M Y').' - '.$end->format('d M Y'),
            'days' => $attempts->count(), 'calendar_days' => $divisor,
            'average_experience_score' => round($total / $divisor, 2), 'experience_status' => $status,
            'starts_on' => $start->toDateString(), 'ends_on' => $end->toDateString()];
    }
    private function summarize(Collection $attempts): array
    {
        return ['completed_attempts' => $attempts->count(), 'experience_days' => $attempts->count(),
            'days_completed' => $attempts->where('passed', true)->count(),
            'experience_yes_total' => $attempts->sum('experience_score'),
            'status_counts' => ['Low Tracking' => $attempts->where('experience_status', 'Low Tracking')->count(),
                'Moderate' => $attempts->where('experience_status', 'Moderate')->count(),
                'High' => $attempts->where('experience_status', 'High')->count()],
            'legacy_attempts' => $attempts->filter(fn ($attempt) => (int) $attempt->scoring_version < 2)->count()];
    }
}

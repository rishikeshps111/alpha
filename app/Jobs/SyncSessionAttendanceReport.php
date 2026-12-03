<?php

namespace App\Jobs;

use App\Models\SessionSchedule;
use App\Services\ZoomAttendanceReportService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncSessionAttendanceReport implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public int $sessionId,
        public string $occurrenceDate,
    ) {
        $this->onQueue('zoom-attendance');
    }

    public function handle(ZoomAttendanceReportService $zoomAttendanceReportService): void
    {
        $session = SessionSchedule::query()->find($this->sessionId);

        if (!$session) {
            return;
        }

        $zoomAttendanceReportService->syncSessionForDate(
            $session,
            Carbon::parse($this->occurrenceDate, config('services.zoom.timezone', 'Asia/Kolkata')),
        );
    }
}
<?php

namespace App\Jobs;

use App\Models\SessionSchedule;
use App\Services\ZoomRegistrantPreparationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PrepareSessionZoomLinks implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public int $sessionId,
        public array $emails = [],
        public int $limit = 0,
    ) {
        $this->onQueue('zoom-links');
    }

    public function handle(ZoomRegistrantPreparationService $zoomRegistrantPreparationService): void
    {
        $session = SessionSchedule::query()->find($this->sessionId);

        if (!$session) {
            return;
        }

        $zoomRegistrantPreparationService->prepareSession($session, $this->emails, $this->limit);
    }
}
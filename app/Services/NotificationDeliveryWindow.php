<?php
namespace App\Services;
use App\Models\Notification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class NotificationDeliveryWindow
{
    private bool $loaded = false;
    private ?object $policy = null;
    public function policy(): ?object
    {
        if (!$this->loaded) {
            $this->policy = Schema::hasTable('notification_delivery_windows') ? DB::table('notification_delivery_windows')->find(1) : null;
            $this->loaded = true;
        }
        return $this->policy;
    }
    public function bounds(): ?array
    {
        $policy = $this->policy();
        if (!$policy) return null; // Fail closed while a rolling deployment installs the cutoff.
        $now = CarbonImmutable::now('Asia/Kolkata');
        $cutoff = CarbonImmutable::parse($policy->started_at_utc)->timezone('Asia/Kolkata');
        $start = $cutoff->gt($now->startOfDay()) ? $cutoff : $now->startOfDay();
        return $start->gt($now) ? null : ['start' => $start, 'now' => $now, 'cutoff' => $cutoff];
    }
    public function allows($at): bool
    {
        $bounds = $this->bounds();
        if (!$bounds || !$at) return false;
        $at = CarbonImmutable::parse($at)->timezone('Asia/Kolkata');
        return $at->gte($bounds['start']) && $at->lte($bounds['now']);
    }
    public function constrain($query, string $eventExpression, string $watermark)
    {
        $bounds = $this->bounds();
        if (!$bounds) return $query->whereRaw('1 = 0');
        return $query->where('id', '>', $this->policy()->{$watermark})
            ->where('created_at', '>=', $bounds['start']->timezone(config('app.timezone'))->toDateTimeString())
            ->whereBetween(DB::raw($eventExpression), [$bounds['start']->toDateTimeString(), $bounds['now']->toDateTimeString()]);
    }
    public function legacy(User $user)
    {
        return $this->constrain(Notification::where('user_id', $user->id), 'COALESCE(event_at, created_at)', 'legacy_after_id');
    }
    public function announcementIsNew($notice): bool
    {
        $policy = $this->policy();
        if (!$policy || !$this->allows($notice->updated_at)) return false;
        $revisions = json_decode($policy->announcement_revisions, true) ?: [];
        return !isset($revisions[$notice->id]) || (int) $notice->revision > (int) $revisions[$notice->id];
    }
}

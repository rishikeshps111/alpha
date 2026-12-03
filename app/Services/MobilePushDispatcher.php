<?php
namespace App\Services;
use App\Models\MobilePushDevice;
use App\Models\MobilePushDelivery;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
class MobilePushDispatcher
{
    public function __construct(private FirebaseMessagingClient $client, private NotificationDeliveryWindow $window) {}
    public function settings(): ?object
    {
        return Schema::hasTable('mobile_push_settings') ? DB::table('mobile_push_settings')->find(1) : null;
    }
    private function deviceActive(MobilePushDevice $device): bool
    {
        return $device->enabled && $device->fcm_token && User::whereKey($device->user_id)->whereIn('status',['Active','active'])->exists()
            && DB::table('user_api_tokens')->where('user_id',$device->user_id)->where('device_id',$device->device_id)->exists();
    }
    private function eligibleEvents(User $user, MobilePushDevice $device, object $settings): array
    {
        $cutoff=CarbonImmutable::parse($settings->activated_at_utc)->timezone('Asia/Kolkata');
        $events=[];
        $legacy=$this->window->legacy($user)->where('id','>',$settings->legacy_after_id)->get();
        foreach ($legacy as $item) {
            $at=$item->event_at ?: $item->created_at;
            if ($at->lt($cutoff) || $item->created_at->lt($cutoff) || $item->created_at->lt($device->registered_at)) continue;
            $phase=$item->event_key && str_starts_with($item->event_key,'session:') ? substr($item->event_key,strrpos($item->event_key,':')+1) : 'system';
            $data=$item->session_id ? ['session_id'=>(string)$item->session_id,'screen'=>'session'] : ['screen'=>'notifications'];
            $events[]=['source'=>'legacy','source_id'=>$item->id,'notification_key'=>'legacy:'.$item->id,'type'=>$phase,
                'title'=>$item->title,'message'=>$item->message,'event_at'=>$at->copy()->timezone('Asia/Kolkata')->toIso8601String(),'data'=>$data];
        }
        $mobile=app(MobileNotificationService::class)->visible($user)->where('id','>',$settings->mobile_after_id)->get();
        foreach ($mobile as $item) {
            if ($item->event_at->lt($cutoff) || $item->created_at->lt($cutoff) || $item->created_at->lt($device->registered_at)) continue;
            if ($item->type==='announcement') {
                $snapshots=json_decode($settings->announcement_revisions ?? '{}',true) ?: [];
                $noticeId=$item->data['announcement_id']??null;
                // Scheduled announcements append the IST occurrence date. The
                // revision is always the third component of the event key.
                $revision=(int)(explode(':', $item->event_key)[2] ?? 0);
                if (isset($snapshots[$noticeId]) && $revision<=(int)$snapshots[$noticeId]) continue;
            }
            $eventData=$item->data ?? [];
            $eventExpiry=null;
            $pushTitle=$item->title;
            $pushMessage=$item->message;
            if ($item->type==='announcement') {
                $pushMessage=$item->title."\n".$item->message;
            }
            if ($item->type==='independent_alarm') {
                $alarm=\App\Models\IndependentAlarm::find($eventData['alarm_id']??0);
                $scheduled=$alarm ? CarbonImmutable::parse(CarbonImmutable::now('Asia/Kolkata')->toDateString().' '.$alarm->alarm_time,'Asia/Kolkata') : null;
                if (!$scheduled || !$item->event_at->equalTo($scheduled)) continue;
                $policy=app(AlarmNotificationPolicy::class);
                $eventExpiry=$policy->expiresAt($item->event_at);
                if ($eventExpiry->lte(CarbonImmutable::now('Asia/Kolkata'))) continue;
                $eventData=array_merge($eventData,$policy->data((int)$eventData['alarm_id'],$item->event_key,$item->event_at));
                $skillNames=\App\Models\SkillLevel::whereIn('id',$alarm->skill_level_ids ?? [])->orderBy('id')->pluck('name')->all();
                $pushTitle='independent alarm';
                $pushMessage='Title: '.$alarm->title."\nTime (IST): ".$scheduled->format('h:i A')."\nSkill Levels: ".implode(', ',$skillNames);
            }
            $events[]=['source'=>'mobile','source_id'=>$item->id,'notification_key'=>'mobile:'.$item->id,'type'=>$item->type,
                'title'=>$pushTitle,'message'=>$pushMessage,'event_at'=>$item->event_at->copy()->timezone('Asia/Kolkata')->toIso8601String(),'data'=>$eventData,'expires_at'=>$eventExpiry?->toIso8601String()];
        }
        return $events;
    }
    // A single alarm/checkpoint can target the whole active user base at the
    // same minute.  Keeping this at 100 leaves later users queued until the
    // five-minute alarm delivery window has already expired.
    public function run(int $limit=500): array
    {
        $stats=['queued'=>0,'sent'=>0,'retry'=>0,'failed'=>0,'skipped'=>0];
        $settings=$this->settings();
        if (!$settings || !$settings->enabled || !$settings->activated_at_utc || !$settings->project_id || !$this->window->bounds()) return $stats;
        $now=CarbonImmutable::now('Asia/Kolkata'); $expires=$now->addDay()->startOfDay();
        MobilePushDelivery::whereIn('status',['pending','retry','processing'])->where('expires_at','<=',$now)->update(['status'=>'expired','processing_at'=>null]);
        $deviceIds=MobilePushDevice::where('enabled',true)->whereNotNull('token_hash')->pluck('user_id')->unique();
        User::whereIn('id',$deviceIds)->whereIn('status',['Active','active'])->orderBy('id')->chunkById(100,function ($users) use ($settings,$expires,&$stats) {
            foreach ($users as $user) {
                $devices=MobilePushDevice::where('user_id',$user->id)->where('enabled',true)->get()->filter(fn($d)=>$this->deviceActive($d));
                if ($devices->isEmpty()) continue;
                // Closed-app delivery must not depend on the user polling session-notification.
                try { app(SessionNotificationService::class)->refresh($user,app(ZoomSessionService::class),false); }
                catch (\Throwable $e) { Log::warning('Push session generation failed',['user_id'=>$user->id,'code'=>'SESSION_GENERATION_FAILED']); }
                app(MobileNotificationService::class)->sync($user);
                foreach ($devices as $device) foreach ($this->eligibleEvents($user,$device,$settings) as $event) {
                    $row=MobilePushDelivery::firstOrCreate(['device_id'=>$device->id,'notification_key'=>$event['notification_key']],
                        ['user_id'=>$user->id,'source'=>$event['source'],'source_id'=>$event['source_id'],'status'=>'pending','expires_at'=>isset($event['expires_at']) ? CarbonImmutable::parse($event['expires_at'])->min($expires) : $expires]);
                    if ($row->wasRecentlyCreated) $stats['queued']++;
                }
            }
        });
        $ids=MobilePushDelivery::where('expires_at','>',$now)->where(function($q) use ($now) {
            $q->whereIn('status',['pending','retry'])->where(function($q)use($now){$q->whereNull('next_attempt_at')->orWhere('next_attempt_at','<=',$now);})
                ->orWhere(fn($q)=>$q->where('status','processing')->where('processing_at','<',$now->subMinutes(5)));
        })->orderBy('id')->limit(max(1,min(500,$limit)))->pluck('id');
        foreach ($ids as $id) {
            $row=DB::transaction(function()use($id) {
                $r=MobilePushDelivery::whereKey($id)->lockForUpdate()->first();
                if (!$r || in_array($r->status,['sent','expired','failed','skipped'],true)) return null;
                if ($r->status==='processing' && $r->processing_at?->gt(now()->subMinutes(5))) return null;
                if ($r->status==='retry' && $r->next_attempt_at?->gt(now())) return null;
                $r->update(['status'=>'processing','processing_at'=>now(),'attempts'=>$r->attempts+1]);return $r;
            });
            if (!$row) continue;
            $device=MobilePushDevice::find($row->device_id); $user=User::find($row->user_id); $live=$this->settings();
            if (!$device || !$user || !$live?->enabled || $device->user_id!==$user->id || !$this->deviceActive($device) || $row->expires_at->lte(CarbonImmutable::now('Asia/Kolkata'))) {
                $row->update(['status'=>'skipped','processing_at'=>null,'last_error_code'=>'INELIGIBLE']);$stats['skipped']++;continue;
            }
            $event=collect($this->eligibleEvents($user,$device,$live))->firstWhere('notification_key',$row->notification_key);
            if (!$event) { $row->update(['status'=>'skipped','processing_at'=>null,'last_error_code'=>'EVENT_NO_LONGER_VISIBLE']);$stats['skipped']++;continue; }
            if (isset($event['expires_at']) && CarbonImmutable::parse($event['expires_at'])->lt($row->expires_at)) $row->update(['expires_at'=>CarbonImmutable::parse($event['expires_at'])]);
            try { $result=$this->client->send($live->project_id,$device->fcm_token,$event,$row->expires_at,false,$device->platform==='android' && $device->supports_alarm_actions); }
            catch (\RuntimeException $e) { $result=['status'=>'retry','code'=>'CREDENTIAL_CONFIGURATION_ERROR','retry_after'=>60]; }
            if ($result['status']==='sent') {
                $row->update(['status'=>'sent','sent_at'=>now(),'processing_at'=>null,'provider_message_id'=>$result['message_id'],'last_error_code'=>null]);$stats['sent']++;
            } elseif ($result['status']==='retry' && $row->attempts<5) {
                $delay=max($result['retry_after']??60,min(1800,60*(2**($row->attempts-1))));
                $row->update(['status'=>'retry','next_attempt_at'=>now()->addSeconds($delay+random_int(0,15)),'processing_at'=>null,'last_error_code'=>$result['code']]);$stats['retry']++;
                if ($result['code']==='CREDENTIAL_CONFIGURATION_ERROR') break;
            } else {
                $row->update(['status'=>$result['status']==='expired'?'expired':'failed','processing_at'=>null,'last_error_code'=>$result['code']??'SEND_FAILED']);$stats['failed']++;
                if ($result['status']==='invalid_device') $device->update(['enabled'=>false,'fcm_token'=>null,'token_hash'=>null]);
            }
        }
        return $stats;
    }
}

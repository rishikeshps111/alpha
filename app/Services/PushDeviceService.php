<?php
namespace App\Services;
use App\Models\MobilePushDevice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class PushDeviceService
{
    public function useInstallation(User $user, string $deviceId): void
    {
        if (Schema::hasTable('mobile_push_devices')) {
            MobilePushDevice::where('device_id',$deviceId)->where('user_id','!=',$user->id)
                ->update(['enabled'=>false,'fcm_token'=>null,'token_hash'=>null]);
        }
    }
    public function register(User $user, string $deviceId, string $platform, ?string $token, bool $supportsAlarmActions=false): bool
    {
        abort_unless(Schema::hasTable('mobile_push_devices'),503,'Push registration is temporarily unavailable.');
        return DB::transaction(function () use ($user,$deviceId,$platform,$token,$supportsAlarmActions) {
            if ($token===null) {
                $this->useInstallation($user,$deviceId);
                $this->unregister($user,$deviceId);
                return false;
            }
            $hash=hash('sha256',$token);
            // A provider token represents one installation. A reused installation belongs only to its current account.
            MobilePushDevice::where('token_hash',$hash)->where('device_id','!=',$deviceId)
                ->update(['enabled'=>false,'token_hash'=>null,'fcm_token'=>null]);
            $device=MobilePushDevice::where('device_id',$deviceId)->lockForUpdate()->first();
            $changed=!$device || $device->user_id!==$user->id || $device->token_hash!==$hash || !$device->enabled;
            $device ??= new MobilePushDevice(['device_id'=>$deviceId]);
            $device->fill(['user_id'=>$user->id,'platform'=>$platform,'fcm_token'=>$token,'token_hash'=>$hash,'enabled'=>true,'supports_alarm_actions'=>$platform==='android' && $supportsAlarmActions]);
            if ($changed) $device->registered_at=now();
            $device->save();
            return true;
        });
    }
    public function setAlarmActions(User $user,string $deviceId,string $platform,bool $supported): void
    {
        MobilePushDevice::where('user_id',$user->id)->where('device_id',$deviceId)->where('platform',$platform)->where('enabled',true)
            ->update(['supports_alarm_actions'=>$platform==='android' && $supported]);
    }
    public function unregister(User $user, string $deviceId): void
    {
        if (Schema::hasTable('mobile_push_devices')) {
            MobilePushDevice::where('user_id',$user->id)->where('device_id',$deviceId)
                ->update(['enabled'=>false,'fcm_token'=>null,'token_hash'=>null]);
        }
    }
}

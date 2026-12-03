<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class DeviceController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate(['device_id' => 'required|string|max:191', 'device_name' => 'nullable|string|max:191', 'device_platform' => 'required|in:android,ios', 'fcm_token' => 'nullable|string|min:20|max:4096|regex:/^\\S+$/', 'supports_alarm_actions' => 'sometimes|boolean',]);
        $fcmToken = $data['fcm_token'] ?? null;
        $alarmActions = (bool) ($data['supports_alarm_actions'] ?? false);
        unset($data['fcm_token'], $data['supports_alarm_actions']);
        $hash = hash('sha256', $request->bearerToken());
        DB::table('user_api_tokens')->updateOrInsert(['user_id' => $request->user()->id, 'token' => $hash],
            $data + ['last_used_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $response = ['status' => true, 'message' => 'Current device registered.'];
        app(\App\Services\PushDeviceService::class)->useInstallation($request->user(), $data['device_id']);
        if ($request->has('fcm_token')) {
            $response['push_registered'] = app(\App\Services\PushDeviceService::class)->register($request->user(), $data['device_id'], $data['device_platform'], $fcmToken, $alarmActions);
        }
        if ($request->has('supports_alarm_actions')) {
            if (!$request->has('fcm_token')) app(\App\Services\PushDeviceService::class)->setAlarmActions($request->user(), $data['device_id'], $data['device_platform'], $alarmActions);
            $response['supports_alarm_actions'] = (bool) \App\Models\MobilePushDevice::where('user_id',$request->user()->id)->where('device_id',$data['device_id'])->where('platform',$data['device_platform'])->where('enabled',true)->value('supports_alarm_actions');
        }
        return response()->json($response);
    }
}

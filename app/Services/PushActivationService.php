<?php
namespace App\Services;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
class PushActivationService
{
    public function activate(string $project): object
    {
        app(FirebaseMessagingClient::class)->verifyAccess($project);
        return DB::transaction(function()use($project) {
            $settings=DB::table('mobile_push_settings')->where('id',1)->lockForUpdate()->first();
            if (!$settings) throw new RuntimeException('Push settings have not been installed.');
            if ($settings->enabled) {
                if ($settings->project_id!==$project) throw new RuntimeException('Disable the previous Firebase configuration before changing projects.');
                return $settings;
            }
            DB::table('mobile_push_settings')->where('id',1)->update(['enabled'=>true,'project_id'=>$project,
                'activated_at_utc'=>CarbonImmutable::now('UTC')->toIso8601String(),
                'announcement_revisions'=>json_encode(DB::table('announcement_notices')->pluck('revision','id')->all()),
                'legacy_after_id'=>DB::table('notifications')->max('id')??0,'mobile_after_id'=>DB::table('mobile_notifications')->max('id')??0,'updated_at'=>now()]);
            return DB::table('mobile_push_settings')->find(1);
        });
    }
}

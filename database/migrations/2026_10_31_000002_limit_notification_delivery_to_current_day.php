<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_delivery_windows', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('started_at_utc', 35);
            $table->unsignedBigInteger('legacy_after_id');
            $table->unsignedBigInteger('mobile_after_id');
            $table->json('announcement_revisions');
        });
        DB::transaction(function () {
            $legacy = DB::table('notifications')->max('id') ?? 0;
            $mobile = DB::table('mobile_notifications')->max('id') ?? 0;
            $revisions = DB::table('announcement_notices')->pluck('revision', 'id')->all();
            DB::table('notification_delivery_windows')->insert([
                'id' => 1, 'started_at_utc' => CarbonImmutable::now('UTC')->toIso8601String(),
                'legacy_after_id' => $legacy, 'mobile_after_id' => $mobile,
                'announcement_revisions' => json_encode($revisions),
            ]);
        });
    }
    public function down(): void
    {
        throw new RuntimeException('Preserve the delivery cutoff and notification history; rollback requires review.');
    }
};

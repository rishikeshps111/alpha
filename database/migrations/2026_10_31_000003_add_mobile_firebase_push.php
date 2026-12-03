<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('mobile_push_settings', function (Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary(); $t->boolean('enabled')->default(false);
            $t->string('project_id')->nullable(); $t->string('activated_at_utc',35)->nullable();
            $t->unsignedBigInteger('legacy_after_id')->default(0); $t->unsignedBigInteger('mobile_after_id')->default(0);
            $t->json('announcement_revisions')->nullable();
            $t->timestamps();
        });
        DB::table('mobile_push_settings')->insert(['id'=>1,'enabled'=>false,'created_at'=>now(),'updated_at'=>now()]);
        Schema::create('mobile_push_devices', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->index(); $t->string('device_id',191)->unique();
            $t->text('fcm_token')->nullable(); $t->string('token_hash',64)->nullable()->unique();
            $t->string('platform',10); $t->boolean('enabled')->default(true); $t->timestamp('registered_at'); $t->timestamps();
        });
        Schema::create('mobile_push_deliveries', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('device_id'); $t->unsignedBigInteger('user_id')->index();
            $t->string('notification_key',100); $t->string('source',10); $t->unsignedBigInteger('source_id');
            $t->string('status',20)->default('pending')->index(); $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at'); $t->timestamp('next_attempt_at')->nullable(); $t->timestamp('processing_at')->nullable();
            $t->string('provider_message_id')->nullable(); $t->string('last_error_code',80)->nullable(); $t->timestamp('sent_at')->nullable();
            $t->timestamps(); $t->unique(['device_id','notification_key']);
        });
    }
    public function down(): void { throw new RuntimeException('Preserve push registrations and delivery history; rollback requires review.'); }
};

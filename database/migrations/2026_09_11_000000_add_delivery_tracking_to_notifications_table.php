<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // `session_id` exists in the current production schema but is not
            // part of the original create migration. Anchor these portable
            // fields to Laravel's standard timestamp instead.
            $table->string('event_key')->nullable()->after('updated_at');
            $table->timestamp('event_at')->nullable()->after('event_key');
            $table->timestamp('delivered_at')->nullable()->after('event_at');
            $table->unique(['user_id', 'event_key'], 'notifications_user_event_key_unique');
            $table->index(['user_id', 'delivered_at'], 'notifications_user_delivered_at_index');
        });

        // Existing rows were already available to the mobile client before
        // delivery tracking existed. Do not replay that historical backlog.
        DB::table('notifications')
            ->whereNull('delivered_at')
            ->update(['delivered_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropUnique('notifications_user_event_key_unique');
            $table->dropIndex('notifications_user_delivered_at_index');
            $table->dropColumn(['event_key', 'event_at', 'delivered_at']);
        });
    }
};

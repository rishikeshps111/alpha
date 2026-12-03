<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('mobile_push_devices','supports_alarm_actions')) Schema::table('mobile_push_devices',function(Blueprint $table){$table->boolean('supports_alarm_actions')->default(false);});
    }
    public function down(): void { throw new RuntimeException('Preserve device capability registrations; rollback requires review.'); }
};

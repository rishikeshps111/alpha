<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE supplement_alarms ENGINE=InnoDB');

        Schema::table('supplement_alarms', function (Blueprint $table) {
            $table->text('description')->nullable()->after('session_time');
            $table->unsignedBigInteger('created_by_admin_user_id')->nullable()->after('user_id');
            $table->foreign('created_by_admin_user_id')->references('id')->on('admin_users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('supplement_alarms', function (Blueprint $table) {
            $table->dropForeign(['created_by_admin_user_id']);
            $table->dropColumn(['description', 'created_by_admin_user_id']);
        });
    }
};
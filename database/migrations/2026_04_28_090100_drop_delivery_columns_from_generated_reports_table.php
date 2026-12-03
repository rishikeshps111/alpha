<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('generated_reports') && Schema::hasColumn('generated_reports', 'delivery_status')) {
            Schema::table('generated_reports', function (Blueprint $table) {
                $table->dropColumn(['delivery_status', 'queued_at', 'last_error']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('generated_reports') && !Schema::hasColumn('generated_reports', 'delivery_status')) {
            Schema::table('generated_reports', function (Blueprint $table) {
                $table->string('delivery_status')->default('pending')->after('send_to_all');
                $table->timestamp('queued_at')->nullable()->after('delivery_status');
                $table->text('last_error')->nullable()->after('queued_at');
            });
        }
    }
};
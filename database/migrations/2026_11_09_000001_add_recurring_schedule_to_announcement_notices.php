<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('announcement_notices', function (Blueprint $table) {
            $table->json('delivery_weekdays')->nullable();
            $table->time('delivery_time')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('announcement_notices', function (Blueprint $table) {
            $table->dropColumn(['delivery_weekdays', 'delivery_time']);
        });
    }
};

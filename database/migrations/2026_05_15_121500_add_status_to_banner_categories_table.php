<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banner_categories', function (Blueprint $table) {
            $table->string('status', 20)->default('Active')->after('requires_achievement_month');
        });
    }

    public function down(): void
    {
        Schema::table('banner_categories', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
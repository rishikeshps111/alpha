<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prime_meetings', function (Blueprint $table) {
            $table->boolean('status')->default(true)->after('is_general');
        });

        Schema::table('morning_meetings', function (Blueprint $table) {
            $table->boolean('status')->default(true)->after('meeting_time');
        });
    }

    public function down(): void
    {
        Schema::table('prime_meetings', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('morning_meetings', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};

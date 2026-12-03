<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sessions_schedule', function (Blueprint $table) {
            $table->string('session_type')->default('training')->after('session_name');
        });

        DB::table('sessions_schedule')->update([
            'session_type' => 'training',
        ]);
    }

    public function down(): void
    {
        Schema::table('sessions_schedule', function (Blueprint $table) {
            $table->dropColumn('session_type');
        });
    }
};
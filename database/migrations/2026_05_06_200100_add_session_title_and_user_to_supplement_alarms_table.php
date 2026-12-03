<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplement_alarms', function (Blueprint $table) {
            $table->foreignId('session_title_id')->nullable()->after('session_title')->constrained('session_titles')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->after('session_title_id')->constrained('users')->nullOnDelete();
        });

        DB::statement('UPDATE supplement_alarms sa INNER JOIN session_titles st ON st.name = sa.session_title SET sa.session_title_id = st.id WHERE sa.session_title_id IS NULL');
    }

    public function down(): void
    {
        Schema::table('supplement_alarms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('session_title_id');
        });
    }
};
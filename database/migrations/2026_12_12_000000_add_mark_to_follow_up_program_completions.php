<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('follow_up_program_completions', function (Blueprint $table) {
            $table->unsignedTinyInteger('mark')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('follow_up_program_completions', function (Blueprint $table) {
            $table->dropColumn('mark');
        });
    }
};

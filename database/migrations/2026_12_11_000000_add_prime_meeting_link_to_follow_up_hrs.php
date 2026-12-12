<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('follow_up_hrs', function (Blueprint $table) {
            $table->string('prime_meeting_link', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('follow_up_hrs', function (Blueprint $table) {
            $table->dropColumn('prime_meeting_link');
        });
    }
};

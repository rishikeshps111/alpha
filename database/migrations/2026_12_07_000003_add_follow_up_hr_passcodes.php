<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('follow_up_hrs', function (Blueprint $table) {
            $table->text('passcode')->nullable();
            $table->string('passcode_hash', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('follow_up_hrs', function (Blueprint $table) {
            $table->dropUnique('follow_up_hrs_passcode_hash_unique');
            $table->dropColumn(['passcode', 'passcode_hash']);
        });
    }
};

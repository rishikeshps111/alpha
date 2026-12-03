<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prime_meetings', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete()->after('id');
            $table->boolean('is_general')->default(true)->after('user_id')->comment('true for general meeting, false for user-specific');
        });
    }

    public function down(): void
    {
        Schema::table('prime_meetings', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['user_id']);
            $table->dropColumn(['user_id', 'is_general']);
        });
    }
};

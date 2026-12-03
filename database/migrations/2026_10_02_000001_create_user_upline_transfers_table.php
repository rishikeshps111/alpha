<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('user_upline_transfers')) return;
        Schema::create('user_upline_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('inactive_user_id');
            $table->unsignedBigInteger('member_user_id')->index();
            $table->unsignedBigInteger('temporary_upline_id');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['inactive_user_id', 'closed_at']);
        });
    }

    public function down(): void
    {
        // Keep reassignment history: it is required for safe reactivation.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('status', 20)->default('approved')->change();
        });

        // Migrate existing pending status banners to approved
        \Illuminate\Support\Facades\DB::table('banners')
            ->where('status', 'pending')
            ->update(['status' => 'approved']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
        });
    }
};

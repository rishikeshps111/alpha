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
        Schema::table('grid_messages', function (Blueprint $table) {
            $table->boolean('was_recycled')->default(false)->comment('Tracks if this cell was filled and then cleared');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grid_messages', function (Blueprint $table) {
            $table->dropColumn('was_recycled');
        });
    }
};

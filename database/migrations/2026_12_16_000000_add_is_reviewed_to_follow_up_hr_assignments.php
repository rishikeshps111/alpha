<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('follow_up_hr_assignments', function (Blueprint $table) {
            $table->boolean('is_reviewed')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('follow_up_hr_assignments', function (Blueprint $table) {
            $table->dropColumn('is_reviewed');
        });
    }
};

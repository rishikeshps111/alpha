<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('follow_up_hr_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follow_up_hr_id')->constrained('follow_up_hrs')->cascadeOnDelete();
            $table->string('name');
            $table->string('name_key', 64);
            $table->string('status', 8)->default('Active');
            $table->unique(['follow_up_hr_id', 'name_key']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_hr_lines');
    }
};

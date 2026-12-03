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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
        $table->string('role');

        $table->date('date');
        $table->string('session'); // Morning / Evening

        $table->time('start_time')->nullable();
        $table->time('end_time')->nullable();

        $table->string('status'); // Full / Partial / Absent
        $table->string('remarks')->nullable();

        $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_attendance_syncs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('sessions_schedule')->cascadeOnDelete();
            $table->date('occurrence_date');
            $table->string('status')->default('pending');
            $table->unsignedInteger('imported_events')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(['session_id', 'occurrence_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_attendance_syncs');
    }
};
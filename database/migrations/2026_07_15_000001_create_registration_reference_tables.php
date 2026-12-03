<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('registration_states', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('registration_districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('state_id')->constrained('registration_states')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['state_id', 'name']);
        });

        Schema::create('registration_languages', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_languages');
        Schema::dropIfExists('registration_districts');
        Schema::dropIfExists('registration_states');
    }
};

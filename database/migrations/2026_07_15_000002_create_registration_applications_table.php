<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('registration_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('mobile', 20);
            $table->foreignId('state_id')->constrained('registration_states');
            $table->foreignId('district_id')->constrained('registration_districts');
            $table->foreignId('language_id')->constrained('registration_languages');
            $table->timestamps();
            $table->index('mobile');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_applications');
    }
};

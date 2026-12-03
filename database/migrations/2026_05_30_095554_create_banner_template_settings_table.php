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
        Schema::create('banner_template_settings', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('selected_system')->nullable();
            $table->string('selected_template')->nullable();
            $table->string('selected_mode')->nullable();
            $table->string('selected_level')->nullable();
            $table->string('template_file');
            $table->string('status')->default('Active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banner_template_settings');
    }
};

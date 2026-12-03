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
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
             $table->string('title');
            $table->enum('type', ['video', 'document', 'link']);
            $table->string('category')->nullable();

            $table->string('video_url')->nullable();
            $table->string('file')->nullable();
            $table->string('link')->nullable();

            $table->text('description')->nullable();
            $table->json('assign_role')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};

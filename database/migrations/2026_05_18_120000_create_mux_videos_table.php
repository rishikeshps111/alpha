<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mux_videos', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('mux_upload_id')->nullable()->index();
            $table->string('mux_asset_id')->nullable()->index();
            $table->string('mux_playback_id')->nullable();
            $table->enum('status', ['pending', 'preparing', 'ready', 'errored'])->default('pending');
            $table->text('playback_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mux_videos');
    }
};

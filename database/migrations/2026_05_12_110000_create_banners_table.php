<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('user_name', 191);
            $table->string('user_phone', 20)->nullable();
            $table->string('distributor_id', 50)->nullable();
            $table->string('category', 100);
            $table->string('template_name', 191);
            $table->decimal('monthly_income', 12, 2);
            $table->string('source_photo', 255);
            $table->string('generated_banner', 255);
            $table->string('status', 20)->default('pending');
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_name', 'user_phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
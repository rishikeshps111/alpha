<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banner_option_names', function (Blueprint $table) {
            $table->id();
            $table->string('group_key', 80);
            $table->string('option_value', 191);
            $table->string('display_name', 191);
            $table->timestamps();
            $table->unique(['group_key', 'option_value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_option_names');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_titles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('status')->default('Active');
            $table->softDeletes();
            $table->timestamps();
        });

        $now = now();

        DB::table('session_titles')->insert([
            ['name' => 'Morning', 'status' => 'Active', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Lunch', 'status' => 'Active', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Night', 'status' => 'Active', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('session_titles');
    }
};
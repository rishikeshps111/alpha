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
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('team_code')->unique();
            $table->string('team_title');

            $table->unsignedBigInteger('team_owner');   // user_id
            $table->unsignedBigInteger('team_director'); // user_id

            $table->date('creation_date');

            $table->string('status')->default('Active'); // Active/Inactive

            $table->integer('total_members')->default(0);

            $table->text('team_highlights')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_user_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedTinyInteger('sort_order')->unique();
            $table->timestamps();
        });

        DB::table('registration_user_groups')->insert(
            collect(range(1, 6))->map(fn (int $position) => [
                'name' => 'User ' . $position,
                'sort_order' => $position,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all()
        );

        Schema::table('registration_applications', function (Blueprint $table) {
            $table->foreignId('registration_user_group_id')
                ->nullable()
                ->after('language_id')
                ->constrained('registration_user_groups')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('registration_applications', function (Blueprint $table) {
            $table->dropForeign(['registration_user_group_id']);
            $table->dropColumn('registration_user_group_id');
        });

        Schema::dropIfExists('registration_user_groups');
    }
};

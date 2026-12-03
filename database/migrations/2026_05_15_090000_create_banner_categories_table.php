<?php

use App\Models\BannerCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banner_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 50)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('requires_monthly_income')->default(false);
            $table->boolean('requires_achievement_month')->default(false);
            $table->timestamps();
        });

        DB::table('banner_categories')->insert([
            [
                'name' => 'Consistency Banner (CNC)',
                'slug' => BannerCategory::SLUG_CONSISTENCY,
                'sort_order' => 1,
                'requires_monthly_income' => false,
                'requires_achievement_month' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Income Banner',
                'slug' => BannerCategory::SLUG_INCOME,
                'sort_order' => 2,
                'requires_monthly_income' => true,
                'requires_achievement_month' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Level Achievement',
                'slug' => BannerCategory::SLUG_ACHIEVEMENT,
                'sort_order' => 3,
                'requires_monthly_income' => false,
                'requires_achievement_month' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_categories');
    }
};
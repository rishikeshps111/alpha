<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Update banners table structure
        Schema::table('banners', function (Blueprint $table) {
            $table->string('team_leader_name', 191)->nullable()->after('user_name');
            $table->string('dm_name', 191)->nullable()->after('team_leader_name');
            $table->string('selected_system', 50)->nullable()->after('category');
            $table->string('source_photo_2', 255)->nullable()->after('source_photo');
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        // Save existing banners to prevent foreign key errors before truncating
        $existingBanners = DB::table('banners')->get();

        // 2. Truncate and Seed banner categories
        Schema::disableForeignKeyConstraints();
        DB::table('banner_categories')->truncate();
        Schema::enableForeignKeyConstraints();

        DB::table('banner_categories')->insert([
            [
                'id' => 1,
                'name' => 'Welcome Banner',
                'slug' => 'welcome',
                'sort_order' => 1,
                'status' => 'Active',
                'requires_monthly_income' => 0,
                'requires_achievement_month' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'Consistency Banner',
                'slug' => 'consistency',
                'sort_order' => 2,
                'status' => 'Active',
                'requires_monthly_income' => 0,
                'requires_achievement_month' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'name' => 'Income Banner',
                'slug' => 'income',
                'sort_order' => 3,
                'status' => 'Active',
                'requires_monthly_income' => 1,
                'requires_achievement_month' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'name' => 'Mode Achievement Banner',
                'slug' => 'mode_achievement',
                'sort_order' => 4,
                'status' => 'Active',
                'requires_monthly_income' => 0,
                'requires_achievement_month' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'name' => 'Level Achievement Banner',
                'slug' => 'level_achievement',
                'sort_order' => 5,
                'status' => 'Active',
                'requires_monthly_income' => 0,
                'requires_achievement_month' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Restore existing banners mapping to new categories if possible
        foreach ($existingBanners as $banner) {
            $newCategoryId = 1;
            if ($banner->category === 'Income Banner') {
                $newCategoryId = 3;
            } elseif ($banner->category === 'Level Achievement') {
                $newCategoryId = 5;
            } elseif (str_contains(strtolower($banner->category), 'consistency')) {
                $newCategoryId = 2;
            }

            DB::table('banners')
                ->where('id', $banner->id)
                ->update(['banner_category_id' => $newCategoryId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Remove added columns and make user_id not null again
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['team_leader_name', 'dm_name', 'selected_system', 'source_photo_2']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });

        // 2. Truncate and restore old categories
        Schema::disableForeignKeyConstraints();
        DB::table('banner_categories')->truncate();
        Schema::enableForeignKeyConstraints();

        DB::table('banner_categories')->insert([
            [
                'id' => 1,
                'name' => 'Consistency Banner (CNC)',
                'slug' => 'consistency',
                'sort_order' => 1,
                'status' => 'Active',
                'requires_monthly_income' => 0,
                'requires_achievement_month' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'Income Banner',
                'slug' => 'income',
                'sort_order' => 2,
                'status' => 'Active',
                'requires_monthly_income' => 1,
                'requires_achievement_month' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'name' => 'Level Achievement',
                'slug' => 'achievement',
                'sort_order' => 3,
                'status' => 'Active',
                'requires_monthly_income' => 0,
                'requires_achievement_month' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
};

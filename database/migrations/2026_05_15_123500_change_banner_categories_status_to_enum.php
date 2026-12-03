<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `banner_categories` MODIFY `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active' AFTER `requires_achievement_month`");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `banner_categories` MODIFY `status` VARCHAR(20) NOT NULL DEFAULT 'Active' AFTER `requires_achievement_month`");
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->foreignId('banner_category_id')->nullable()->after('user_id')->constrained('banner_categories')->nullOnDelete();
            $table->string('achievement_month', 7)->nullable()->after('monthly_income');
        });

        DB::statement("UPDATE banners b JOIN banner_categories bc ON bc.name = b.category SET b.banner_category_id = bc.id WHERE b.banner_category_id IS NULL");

        Schema::table('banners', function (Blueprint $table) {
            $table->decimal('monthly_income', 12, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropConstrainedForeignId('banner_category_id');
            $table->dropColumn('achievement_month');
            $table->decimal('monthly_income', 12, 2)->nullable(false)->change();
        });
    }
};
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration
{
    public function up(): void
    {
        DB::table('banner_categories')->insertOrIgnore([
            'slug' => 'expert_certificate_4_7_days', 'name' => '4–7 Days Expert Certificate',
            'sort_order' => 103, 'status' => 'Inactive',
            'requires_monthly_income' => false, 'requires_achievement_month' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    public function down(): void
    {
        throw new RuntimeException('Preserve certificate templates and generated banners; rollback requires review.');
    }
};

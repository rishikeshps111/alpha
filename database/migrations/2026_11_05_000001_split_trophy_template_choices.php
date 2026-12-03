<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $category = DB::table('banner_categories')->where('slug', 'trophy_achievement')->first();
            if (!$category) return;
            $settings = DB::table('banner_template_settings')->where('category', $category->name);
            if (!(clone $settings)->where('selected_template', 'Fast Start TM')->exists()) {
                // Relabel the existing row in place, retaining its file and audit fields.
                $shared = (clone $settings)->where(fn ($legacy) => $legacy->whereNull('selected_template')->orWhere('selected_template', $category->name))->orderBy('id')->first();
                if ($shared) DB::table('banner_template_settings')->where('id', $shared->id)->update(['selected_template' => 'Fast Start TM']);
            }
        });
    }

    public function down(): void
    {
        // Uploaded choices may have changed after migration. Preserve them on rollback.
    }
};

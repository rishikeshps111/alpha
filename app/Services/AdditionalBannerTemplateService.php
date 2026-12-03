<?php

namespace App\Services;

use App\Models\BannerCategory;
use App\Models\BannerTemplateSetting;
use App\Models\SkillLevel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

class AdditionalBannerTemplateService
{
    public const SLUGS = ['mci_achievement', 'happy_delivery', 'trophy_achievement', 'expert_certificate_4_7_days'];
    public const TROPHIES = ['Fast Start TM', 'Bronze Director'];

    public function usesSkillMode(string $slug): bool
    {
        return in_array($slug, ['mci_achievement', 'happy_delivery'], true);
    }

    public function sections(): array
    {
        $categories = BannerCategory::whereIn('slug', self::SLUGS)->get()->keyBy('slug');
        $skills = SkillLevel::orderBy('id')->get();
        $sections = [];
        foreach (self::SLUGS as $index => $slug) {
            if (!$category = $categories->get($slug)) continue;
            $rows = [];
            $options = $this->usesSkillMode($slug) ? $skills->map(fn ($skill) => ['key' => (string) $skill->id, 'value' => $skill->name])->all() : [['key' => 'default', 'value' => null]];
            if ($slug === 'trophy_achievement') {
                $options = [
                    ['key' => 'fast_start_tm', 'value' => self::TROPHIES[0]],
                    ['key' => 'bronze_director', 'value' => self::TROPHIES[1]],
                ];
            }
            foreach ($options as $option) {
                $rows[] = $option + ['setting' => $this->resolve($slug, $category->name, $option['value'])];
            }
            $sections[] = ['number' => 6 + $index, 'category' => $category, 'rows' => $rows, 'uses_mode' => $this->usesSkillMode($slug)];
        }
        return $sections;
    }

    public function resolve(string $slug, string $categoryName, ?string $mode): ?BannerTemplateSetting
    {
        $query = BannerTemplateSetting::where('category', $categoryName)->where('status', 'Active');
        if ($slug === 'trophy_achievement') {
            $mode = !$mode || $mode === $categoryName ? self::TROPHIES[0] : $mode;
            $specific = (clone $query)->where('selected_template', $mode)->first();
            // A shared pre-upgrade background belongs only to Fast Start TM.
            return $specific ?? ($mode === self::TROPHIES[0]
                ? $query->where(fn ($legacy) => $legacy->whereNull('selected_template')->orWhere('selected_template', $categoryName))->first()
                : null);
        }
        if (!$this->usesSkillMode($slug)) return $query->first();
        $specific = (clone $query)->where('selected_template', $mode)->first();
        // Preserve a previously uploaded shared background; never use another mode's file.
        return $specific ?? $query->whereNull('selected_template')->first();
    }

    public function save(BannerCategory $category, ?string $mode, UploadedFile $file, ?int $adminId): void
    {
        $keys = ['category' => $category->name, 'selected_template' => $mode];
        $setting = BannerTemplateSetting::firstOrNew($keys);
        $directory = public_path('uploads/banner_templates');
        File::ensureDirectoryExists($directory);
        $name = app(BannerImageService::class)->store($file, $directory, $category->slug.'_'.uniqid().'.webp', null);
        $path = 'uploads/banner_templates/'.$name;
        $old = $setting->template_file;
        try {
            $setting->fill(['template_file' => $path, 'status' => 'Active', 'created_by' => $setting->created_by ?? $adminId, 'updated_by' => $adminId])->save();
        } catch (\Throwable $e) {
            File::delete(public_path($path));
            throw $e;
        }
        if ($old && $old !== $path && !BannerTemplateSetting::where('template_file', $old)->exists()) File::delete(public_path($old));
    }
}

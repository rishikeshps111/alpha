<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BannerTemplateSetting;
use App\Services\BannerOptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class BannerTemplateSettingController extends Controller
{
    public function showForm()
    {
        $availableTemplates = app(BannerOptionService::class)->incomeTemplateOptions();

        // 1. Welcome Banner
        $welcomeSetting = BannerTemplateSetting::where('category', 'Welcome Banner')->first();

        // 2. Consistency Banner
        $consistencyTemplates = ['Learning Mode', 'Teaching Mode', 'Duplication Mode', 'SM'];
        $pvs = ['150pv', '300pv'];
        $consistencySettings = [];
        foreach (BannerTemplateSetting::where('category', 'Consistency Banner')->get() as $s) {
            $consistencySettings[$s->selected_template][$s->selected_system] = $s;
        }

        // 3. Income Banner
        $systems = ['LTD System', 'ST System'];
        $incomeSettings = [];
        foreach (BannerTemplateSetting::where('category', 'Income Banner')->get() as $s) {
            $incomeSettings[$s->selected_system][$s->selected_template] = $s;
        }

        // 4. Mode Achievement Banner
        $modes = ['FAST START TM (TM)', 'DUPLICATION MODE (DM)'];
        $modeSettings = BannerTemplateSetting::where('category', 'Mode Achievement Banner')
            ->whereIn('selected_mode', $modes)
            ->get()
            ->keyBy('selected_mode');

        // 5. Level Achievement Banner
        $levels = [
            '12% ABD Achiever',
            'Bronze Director',
            'Silver Director',
            'Gold Director',
            'Star Director',
            'Diamond Director',
            'Crown Director'
        ];
        $levelSettings = BannerTemplateSetting::where('category', 'Level Achievement Banner')
            ->whereIn('selected_level', $levels)
            ->get()
            ->keyBy('selected_level');

        $additionalTemplateSections = app(\App\Services\AdditionalBannerTemplateService::class)->sections();

        return view('admin.banners.template_settings', compact(
            'additionalTemplateSections',
            'availableTemplates',
            'systems',
            'welcomeSetting',
            'consistencyTemplates',
            'consistencySettings',
            'pvs',
            'incomeSettings',
            'modes',
            'modeSettings',
            'levels',
            'levelSettings'
        ));
    }

    public function preview(Request $request)
    {
        $category = $request->query('category');
        
        $query = BannerTemplateSetting::where('category', $category);

        if ($category === 'Consistency Banner') {
            $query->where('selected_template', $request->query('selected_template'))
                  ->where('selected_system', $request->query('selected_system'));
        } elseif ($category === 'Income Banner') {
            $query->where('selected_system', $request->query('selected_system'))
                  ->where('selected_template', $request->query('selected_template'));
        } elseif ($category === 'Mode Achievement Banner') {
            $query->where('selected_mode', $request->query('selected_mode'));
        } elseif ($category === 'Level Achievement Banner') {
            $query->where('selected_level', $request->query('selected_level'));
        }

        $additionalCategory = \App\Models\BannerCategory::where('name', $category)->whereIn('slug', \App\Services\AdditionalBannerTemplateService::SLUGS)->first();
        $setting = $additionalCategory
            ? app(\App\Services\AdditionalBannerTemplateService::class)->resolve($additionalCategory->slug, $category, $request->query('selected_template'))
            : $query->first();

        if ($setting) {
            return response()->json([
                'status' => true,
                'template_file' => asset($setting->template_file)
            ]);
        }

        return response()->json([
            'status' => false,
            'template_file' => null
        ]);
    }

    public function save(Request $request)
    {
        $additionalService = app(\App\Services\AdditionalBannerTemplateService::class);
        $additionalSections = $additionalService->sections();
        $additionalRules = ['additional_banner_files' => 'nullable|array:'.implode(',', array_column(array_map(fn ($s) => ['slug' => $s['category']->slug], $additionalSections), 'slug'))];
        foreach ($additionalSections as $section) {
            $key = 'additional_banner_files.'.$section['category']->slug;
            $additionalRules[$key] = 'nullable|array:'.implode(',', array_column($section['rows'], 'key'));
            $additionalRules[$key.'.*'] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096';
        }
        $request->validate($additionalRules + [
            'welcome_banner_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            
            'consistency_banner_files' => 'nullable|array',
            'consistency_banner_files.*' => 'nullable|array',
            'consistency_banner_files.*.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            
            'income_banner_files' => 'nullable|array',
            'income_banner_files.*' => 'nullable|array',
            'income_banner_files.*.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            
            'mode_achievement_files' => 'nullable|array',
            'mode_achievement_files.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            
            'level_achievement_files' => 'nullable|array',
            'level_achievement_files.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $adminId = Auth::guard('admin')->id();
        $directory = public_path('uploads/banner_templates');
        File::ensureDirectoryExists($directory);

        // 1. Welcome Banner
        if ($request->hasFile('welcome_banner_file')) {
            $setting = BannerTemplateSetting::firstOrNew(['category' => 'Welcome Banner']);
            $file = $request->file('welcome_banner_file');
            $filename = 'welcome_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $filename = app(\App\Services\BannerImageService::class)->store($file, $directory, $filename, null);
            $oldTemplateFile = $setting->template_file;

            $setting->template_file = 'uploads/banner_templates/' . $filename;
            $setting->created_by = $setting->created_by ?? $adminId;
            $setting->updated_by = $adminId;
            $setting->save();
            if ($oldTemplateFile && is_file(public_path($oldTemplateFile))) @unlink(public_path($oldTemplateFile));
        }

        // 2. Consistency Banner
        $consistencyTemplates = ['Learning Mode', 'Teaching Mode', 'Duplication Mode', 'SM'];
        $pvs = ['150pv', '300pv'];
        $consistencyFiles = $request->file('consistency_banner_files') ?? [];
        foreach ($consistencyTemplates as $template) {
            foreach ($pvs as $pv) {
                if (isset($consistencyFiles[$template][$pv])) {
                    $setting = BannerTemplateSetting::firstOrNew([
                        'category' => 'Consistency Banner',
                        'selected_template' => $template,
                        'selected_system' => $pv
                    ]);
                    $file = $consistencyFiles[$template][$pv];
                    $filename = 'consistency_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $filename = app(\App\Services\BannerImageService::class)->store($file, $directory, $filename, null);
                    $oldTemplateFile = $setting->template_file;

                    $setting->template_file = 'uploads/banner_templates/' . $filename;
                    $setting->created_by = $setting->created_by ?? $adminId;
                    $setting->updated_by = $adminId;
                    $setting->save();
                    if ($oldTemplateFile && is_file(public_path($oldTemplateFile))) @unlink(public_path($oldTemplateFile));
                }
            }
        }

        // 3. Income Banner
        $availableTemplates = app(BannerOptionService::class)->incomeTemplateOptions();

        $systems = ['LTD System', 'ST System'];
        $incomeFiles = $request->file('income_banner_files') ?? [];

        foreach ($systems as $system) {
            foreach ($availableTemplates as $baseTemplate) {
                $templateName = ($system === 'LTD System') ? 'DM ' . $baseTemplate : $baseTemplate;
                if (isset($incomeFiles[$system][$templateName])) {
                    $setting = BannerTemplateSetting::firstOrNew([
                        'category' => 'Income Banner',
                        'selected_system' => $system,
                        'selected_template' => $templateName
                    ]);
                    $file = $incomeFiles[$system][$templateName];
                    $filename = 'income_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $filename = app(\App\Services\BannerImageService::class)->store($file, $directory, $filename, null);
                    $oldTemplateFile = $setting->template_file;

                    $setting->template_file = 'uploads/banner_templates/' . $filename;
                    $setting->created_by = $setting->created_by ?? $adminId;
                    $setting->updated_by = $adminId;
                    $setting->save();
                    if ($oldTemplateFile && is_file(public_path($oldTemplateFile))) @unlink(public_path($oldTemplateFile));
                }
            }
        }

        // 4. Mode Achievement Banner
        $modes = ['FAST START TM (TM)', 'DUPLICATION MODE (DM)'];
        $modeFiles = $request->file('mode_achievement_files') ?? [];
        foreach ($modes as $mode) {
            if (isset($modeFiles[$mode])) {
                $setting = BannerTemplateSetting::firstOrNew([
                    'category' => 'Mode Achievement Banner',
                    'selected_mode' => $mode
                ]);
                $file = $modeFiles[$mode];
                $filename = 'mode_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $filename = app(\App\Services\BannerImageService::class)->store($file, $directory, $filename, null);
                $oldTemplateFile = $setting->template_file;

                $setting->template_file = 'uploads/banner_templates/' . $filename;
                $setting->created_by = $setting->created_by ?? $adminId;
                $setting->updated_by = $adminId;
                $setting->save();
                if ($oldTemplateFile && is_file(public_path($oldTemplateFile))) @unlink(public_path($oldTemplateFile));
            }
        }

        // 5. Level Achievement Banner
        $levels = [
            '12% ABD Achiever',
            'Bronze Director',
            'Silver Director',
            'Gold Director',
            'Star Director',
            'Diamond Director',
            'Crown Director'
        ];
        $levelFiles = $request->file('level_achievement_files') ?? [];
        foreach ($levels as $level) {
            if (isset($levelFiles[$level])) {
                $setting = BannerTemplateSetting::firstOrNew([
                    'category' => 'Level Achievement Banner',
                    'selected_level' => $level
                ]);
                $file = $levelFiles[$level];
                $filename = 'level_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $filename = app(\App\Services\BannerImageService::class)->store($file, $directory, $filename, null);
                $oldTemplateFile = $setting->template_file;

                $setting->template_file = 'uploads/banner_templates/' . $filename;
                $setting->created_by = $setting->created_by ?? $adminId;
                $setting->updated_by = $adminId;
                $setting->save();
                if ($oldTemplateFile && is_file(public_path($oldTemplateFile))) @unlink(public_path($oldTemplateFile));
            }
        }

        foreach ($additionalSections as $section) {
            foreach ($section['rows'] as $row) {
                $file = $request->file('additional_banner_files.'.$section['category']->slug.'.'.$row['key']);
                if ($file) $additionalService->save($section['category'], $row['value'], $file, $adminId);
            }
        }

        return redirect()->route('admin.banners.template-settings')->with('success', 'All template settings saved successfully!');
    }
}

<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\BannerCategory;
use App\Models\BannerTemplateSetting;
use App\Services\BannerImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
class BannerCategorySettingsController extends Controller
{
    public function update(Request $request, BannerCategory $category)
    {
        $data = $request->validate(['enabled' => 'required|boolean']);
        $category->update(['status' => $data['enabled'] ? 'Active' : 'Inactive']);
        return back()->with('success', $category->name.' visibility saved.');
    }
    public function template(Request $request, BannerCategory $category, BannerImageService $images)
    {
        abort_unless(in_array($category->slug, ['mci_achievement','happy_delivery','trophy_achievement','expert_certificate_4_7_days']), 404);
        $service = app(\App\Services\AdditionalBannerTemplateService::class);
        $rules = ['template' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096'];
        if ($service->usesSkillMode($category->slug)) $rules['selected_template'] = ['required', \Illuminate\Validation\Rule::in(\App\Models\SkillLevel::pluck('name')->all())];
        $request->validate($rules);
        $service->save($category, $service->usesSkillMode($category->slug) ? $request->input('selected_template') : null, $request->file('template'), auth('admin')->id());
        return back()->with('success', $category->name.' template saved.');
    }
}

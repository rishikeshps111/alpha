<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeneralSetting;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class GeneralSettingController extends Controller
{
    public function index()
    {
        $setting = GeneralSetting::first();
        return view('admin.settings.general', compact('setting'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'app_name' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'mobile_logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'favicon' => 'nullable|mimes:ico,png|max:512',
            'timezone' => 'required',
            'language' => 'required',
        ]);

        $setting = GeneralSetting::first();

        $setting ??= new GeneralSetting();

        $data = [
            'app_name' => trim((string) $request->app_name) ?: ($setting->app_name ?: config('app.name')),
            'timezone' => $request->timezone,
            'language' => $request->language,
            'notification' => $request->notification ?? 0,
        ];

        foreach (['logo', 'mobile_logo', 'favicon'] as $field) {
            if ($request->hasFile($field)) {
                if ($setting->{$field} && file_exists(public_path($setting->{$field}))) unlink(public_path($setting->{$field}));
                $file = $request->file($field); $path = 'uploads/settings/';
                if (!is_dir(public_path($path))) mkdir(public_path($path), 0755, true);
                $filename = time() . '_' . $field . '_' . $file->getClientOriginalName();
                $file->move(public_path($path), $filename); $data[$field] = $path . $filename;
            }
        }

        $setting->fill($data);
        $setting->save();

        // Admin layout and favicon read SiteSetting; keep both settings stores in sync.
        $site = SiteSetting::firstOrNew();
        $site->site_title = $setting->app_name;
        foreach (['logo', 'favicon'] as $field) {
            if (!empty($data[$field])) $site->{$field} = $data[$field];
        }
        $site->save();

        return back()->with('success', 'Settings updated successfully');
    }
}

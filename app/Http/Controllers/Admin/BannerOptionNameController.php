<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BannerOptionNameService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BannerOptionNameController extends Controller
{
    public function update(Request $request, BannerOptionNameService $service)
    {
        $data = $request->validate(['names' => 'required|array', 'names.*' => 'array', 'names.*.*' => 'nullable|string|max:191']);
        DB::transaction(function () use ($data, $service) {
            // Only known option keys can be renamed. Empty captions restore the original name.
            foreach ($service->definitions() as $group => $values) {
                foreach ($values as $value) {
                    if (! array_key_exists($value, $data['names'][str_replace('.', '__', $group)] ?? [])) {
                        continue;
                    }
                    $name = trim((string) $data['names'][str_replace('.', '__', $group)][$value]);
                    if ($name === '' || $name === $value) {
                        DB::table('banner_option_names')->where('group_key', $group)->where('option_value', $value)->delete();
                    } else {
                        DB::table('banner_option_names')->updateOrInsert(['group_key' => $group, 'option_value' => $value], ['display_name' => $name, 'created_at' => now(), 'updated_at' => now()]);
                    }
                }
            }
        });

        return redirect()->route('admin.banners.template-settings')->with('success', 'Banner template and option names saved.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BannerSetting;
use Illuminate\Http\Request;

class BannerSettingController extends Controller
{
    public function create(){
        $setting = BannerSetting::first();
        return view('admin.settings.banner_create',compact('setting'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'      => 'required',
            'sub_title'  => 'required',
            'banner_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $setting = BannerSetting::first();
        $oldImage = $setting?->banner_image;

        $data = $request->only([
            'title',
            'sub_title'
        ]);

        if ($request->hasFile('banner_image')) {
            $file = $request->file('banner_image');
            $filename = 'banner_' . time() . '.' . $file->getClientOriginalExtension();
            $filename = app(\App\Services\BannerImageService::class)->store($file, public_path('uploads/banner'), $filename);

            $data['banner_image'] = 'uploads/banner/' . $filename;
        }

        if ($setting) {
            $setting->update($data);
        } else {
            BannerSetting::create($data);
        }

        if (isset($data['banner_image']) && $oldImage && $oldImage !== $data['banner_image'] && is_file(public_path($oldImage))) unlink(public_path($oldImage));

        return redirect()->back()->with('success', 'Banner settings saved successfully!');
    }



}

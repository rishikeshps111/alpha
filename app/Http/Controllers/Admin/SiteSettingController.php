<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class SiteSettingController extends Controller
{
    public function create(){
        $setting = SiteSetting::first();
        return view('admin.settings.create',compact('setting'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'site_title' => 'required',
            'phone_no'   => 'required',
            'email_id'   => 'required|email',
            'address'    => 'required',
        ]);
        $setting = SiteSetting::first();

        $data = $request->only([
            'site_title',
            'phone_no',
            'email_id',
            'address',
            'map_location',
            'facebook',
            'twitter',
            'instagram',
            'linkedin','latitude' ,
            'longitude' ,'seo_title','seo_keywords','seo_description'
        ]);

        if ($request->hasFile('logo')) {

            if ($setting && $setting->logo && file_exists(public_path($setting->logo))) {
                unlink(public_path($setting->logo));
            }

            $file = $request->file('logo');
            $filename = 'logo_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/site'), $filename);

            $data['logo'] = 'uploads/site/' . $filename;
        }

        if ($request->hasFile('favicon')) {

            if ($setting && $setting->favicon && file_exists(public_path($setting->favicon))) {
                unlink(public_path($setting->favicon));
            }

            $file = $request->file('favicon');
            $filename = 'favicon_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/site'), $filename);

            $data['favicon'] = 'uploads/site/' . $filename;
        }

        if ($setting) {
            $setting->update($data);
        } else {
            SiteSetting::create($data);
        }

        return redirect()->back()->with('success', 'Site settings saved successfully!');
    }
}

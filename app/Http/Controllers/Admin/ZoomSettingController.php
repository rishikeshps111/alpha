<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ZoomSetting;
use Illuminate\Http\Request;

class ZoomSettingController extends Controller
{
    public function index()
    {
        $zoom = ZoomSetting::first(); // only one row
        return view('admin.zoom.index', compact('zoom'));
    }

    // Store or Update
    public function store(Request $request)
    {
        $request->validate([
            'zoom_api_key' => 'required',
            'zoom_secret' => 'required',
        ]);

        $zoom = ZoomSetting::first();

        if ($zoom) {
            $zoom->update([
                'zoom_api_key' => $request->zoom_api_key,
                'zoom_secret' => $request->zoom_secret,
            ]);
        } else {
            ZoomSetting::create([
                'zoom_api_key' => $request->zoom_api_key,
                'zoom_secret' => $request->zoom_secret,
            ]);
        }

        return back()->with('success', 'Zoom Settings Saved Successfully');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SessionSetting;
use Illuminate\Http\Request;

class SessionSettingController extends Controller
{
     public function index()
    {
        $setting = SessionSetting::first();
        return view('admin.settings.session', compact('setting'));
    }

    public function update(Request $request)
    {
        $request->validate([
            // 'session_time'     => 'required',
            'reminder_before'  => 'required|numeric|min:0',
            'reminder_after'   => 'required|numeric|min:0',
            'reminder_after2'   => 'required|numeric|min:0',
            'attendance_rule'  => 'required|string',
            'crown_attendance_open_time' => 'required|date_format:H:i',
        ]);

        $setting = SessionSetting::first();

        $data = [
            'reminder_after2'    => $request->reminder_after2,
            'reminder_before' => $request->reminder_before,
            'reminder_after'  => $request->reminder_after,
            'attendance_rule' => $request->attendance_rule,
            'crown_attendance_open_time' => $request->crown_attendance_open_time,
        ];

        if (!$setting) {
            SessionSetting::create($data);
        } else {
            $setting->update($data);
        }

        return back()->with('success', 'Session settings updated successfully');
    }
}

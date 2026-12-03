<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MuxVideo;
use App\Models\RegistrationVideoSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationVideoController extends Controller
{
    public function activate(Request $request)
    {
        $id = $request->validate(['video_id' => ['required', 'integer']])['video_id'];

        DB::transaction(function () use ($id) {
            $settings = RegistrationVideoSetting::lockForUpdate()->findOrFail(1);
            $video = MuxVideo::findOrFail($id);
            abort_unless($video->registration_only && $video->isReady() && $video->mux_playback_id, 422, 'Select a ready Registration App video.');
            $settings->update(['mux_video_id' => $video->id]);
        });

        return back()->with('success', 'Registration App video published.');
    }
}

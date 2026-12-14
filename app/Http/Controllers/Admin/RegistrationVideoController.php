<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MuxVideo;
use App\Models\RegistrationVideoSetting;
use App\Models\Role;
use App\Services\MuxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RegistrationVideoController extends Controller
{
    public function activate(Request $request)
    {
        $id = $request->validate(['video_id' => ['required', 'integer']])['video_id'];

        DB::transaction(function () use ($id) {
            $settings = RegistrationVideoSetting::lockForUpdate()->find(1) ?? new RegistrationVideoSetting;
            $settings->id = 1;
            $video = MuxVideo::findOrFail($id);
            abort_unless($video->registration_only && $video->isReady() && $video->mux_playback_id, 422, 'Select a ready Registration App video.');
            $settings->mux_video_id = $video->id;
            $settings->save();
        });

        return back()->with('success', 'Registration App video published.');
    }

    public function destroy(Request $request, MuxVideo $video, MuxService $mux)
    {
        abort_unless((int) $request->user('admin')?->role_id === Role::PRIMARY_ROLE_ID, 403);
        abort_unless($video->registration_only && $video->isReady() && $video->mux_playback_id, 404);

        DB::transaction(function () use ($video) {
            $settings = RegistrationVideoSetting::lockForUpdate()->find(1);
            if ($settings && (int) $settings->mux_video_id === $video->id) {
                $settings->delete();
            }
            $video->delete();
        });

        if ($video->mux_asset_id) {
            try {
                $mux->deleteAsset($video->mux_asset_id);
            } catch (\Throwable $error) {
                Log::warning('Mux delete asset failed: ' . $error->getMessage());
            }
        }

        return redirect()->route('admin.registration-app.index')
            ->with('success', 'Registration App video deleted successfully.');
    }
}

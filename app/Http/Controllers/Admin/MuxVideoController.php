<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MuxVideo;
use App\Models\MuxVideoViewer;
use App\Models\RegistrationVideoSetting;
use Illuminate\Support\Facades\DB;
use App\Models\Content;
use App\Services\MuxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class MuxVideoController extends Controller
{
    public function __construct(private MuxService $mux) {}

    public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query   = MuxVideo::query();

        if ($request->filled('search')) {
            $query->where('title', 'LIKE', '%' . $request->search . '%');
        }

        $videos = $query->orderBy('id', 'desc')->paginate($entries)->withQueryString();

        // Best-effort sync to avoid stale "pending" rows when webhook is not reachable.
        foreach ($videos->getCollection() as $video) {
            if (in_array($video->status, ['pending', 'preparing'], true)) {
                try {
                    $this->syncVideoFromMux($video);
                } catch (\Throwable $e) {
                    Log::warning("Mux sync failed for video #{$video->id}: " . $e->getMessage());
                }
            }
        }

        $videos->setCollection(
            $videos->getCollection()->map(function (MuxVideo $video) {
                $fresh = $video->fresh();
                $fresh->setAttribute('public_url', $this->buildPublicWatchUrl($fresh));
                return $fresh;
            })->load('content:id,video_display_position')
        );

        return view('admin.mux_videos.index', compact('videos'));
    }

    public function publicWatch(Request $request, MuxVideo $mux_video)
    {
        abort_if($mux_video->registration_only, 404);
        if (!$request->hasValidSignature()) {
            abort(403, 'This video link is invalid or expired.');
        }

        if (!$mux_video->isReady()) {
            abort(404, 'Video is not available yet.');
        }

        if (!$mux_video->playback_token || $mux_video->isTokenExpired()) {
            abort(403, 'This video link has expired.');
        }

        $signature = (string) $request->query('signature', '');
        $sessionKey = "mux_video_watch_{$mux_video->id}_{$signature}";
        $isAuthorized = (bool) $request->session()->get($sessionKey, false);

        return view('mux_videos.public_watch', [
            'video' => $mux_video,
            'is_authorized' => $isAuthorized,
        ]);
    }

    public function publicWatchAuthorize(Request $request, MuxVideo $mux_video)
    {
        abort_if($mux_video->registration_only, 404);
        // Reconstruct GET request to validate signature since POST route path differs from signed GET route path
        $tempRequest = Request::create(
            route('mux-videos.public-watch', [
                'mux_video' => $mux_video->id,
                'expires' => $request->query('expires'),
                'signature' => $request->query('signature'),
            ]),
            'GET'
        );

        if (!$tempRequest->hasValidSignature()) {
            abort(403, 'This video link is invalid or expired.');
        }

        $payload = $request->validate([
            'viewer_name' => ['required', 'string', 'max:255'],
        ]);

        MuxVideoViewer::query()->create([
            'mux_video_id' => $mux_video->id,
            'viewer_name' => trim($payload['viewer_name']),
            'viewed_at' => now(),
        ]);

        $signature = (string) $request->query('signature', '');
        $sessionKey = "mux_video_watch_{$mux_video->id}_{$signature}";
        $request->session()->put($sessionKey, true);

        return redirect()->route('mux-videos.public-watch', [
            'mux_video' => $mux_video->id,
            'expires' => $request->query('expires'),
            'signature' => $request->query('signature'),
        ]);
    }

    public function viewers(Request $request, MuxVideo $mux_video)
    {
        $query = $mux_video->viewers()->select(['id', 'viewer_name', 'viewed_at']);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            try {
                // User supplies dates in IST (Asia/Kolkata); convert to UTC for DB query
                $startDate = \Carbon\Carbon::createFromFormat('Y-m-d', $request->start_date, 'Asia/Kolkata')
                    ->startOfDay()
                    ->utc();
                $endDate = \Carbon\Carbon::createFromFormat('Y-m-d', $request->end_date, 'Asia/Kolkata')
                    ->endOfDay()
                    ->utc();
                $query->whereBetween('viewed_at', [$startDate, $endDate]);
            } catch (\Exception $e) {
                // Ignore parsing exceptions
            }
        }

        return datatables()->of($query)
            ->editColumn('viewed_at', function ($record) {
                // $record may be a stdClass (raw query) or an Eloquent model.
                // Always parse the raw value and treat it as UTC, then convert to IST.
                $raw = is_object($record) ? ($record->viewed_at ?? null) : null;
                if (!$raw) {
                    return '-';
                }
                return \Carbon\Carbon::parse($raw, 'UTC')
                    ->setTimezone('Asia/Kolkata')
                    ->format('d M Y H:i');
            })
            ->toJson();
    }

    public function buildPublicWatchUrl(MuxVideo $mux_video): ?string
    {
        return $mux_video->publicWatchUrl();
    }

    public function create()
    {
        $contentVideos = Content::where('type', 'link')->orderBy('title')->get();
        return view('admin.mux_videos.create', compact('contentVideos'));
    }

    /**
     * Step 1: Save metadata and create a Mux Direct Upload URL.
     * Returns JSON with upload_url and video_id so the browser can PUT the file.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'content_id'  => 'nullable|exists:contents,id',
        ]);

        $request->validate(['registration_only' => ['sometimes', 'boolean']]);
        try {
            $upload = $this->mux->createDirectUpload();
        } catch (\MuxPhp\ApiException $exception) {
            if (!$request->boolean('registration_only')) {
                throw $exception;
            }

            $response = $exception->getResponseBody();
            $details = ($response === null ? $exception->getMessage() : (is_string($response) ? $response : json_encode($response))) ?: '';
            if ($exception->getCode() === 400 && stripos($details, 'free plan is limited to') !== false) {
                return response()->json([
                    'code' => 'VIDEO_STORAGE_FULL',
                    'message' => 'Video storage is full. Ask your administrator to free up space before uploading.',
                ], 409);
            }

            report($exception);
            return response()->json([
                'code' => 'VIDEO_UPLOAD_UNAVAILABLE',
                'message' => 'Could not start the video upload. Please try again.',
            ], 502);
        }

        $video = MuxVideo::create([
            'title'         => $request->title,
            'description'   => $request->description,
            'mux_upload_id' => $upload['upload_id'],
            'status'        => 'pending',
            'content_id'    => $request->boolean('registration_only') ? null : $request->content_id,
            'registration_only' => $request->boolean('registration_only'),
        ]);

        return response()->json([
            'upload_url' => $upload['upload_url'],
            'video_id'   => $video->id,
        ]);
    }

    /**
     * Called by the browser after the file upload to Mux completes.
     * Marks the video as "preparing" (Mux is processing).
     */
    public function uploadComplete(Request $request, MuxVideo $mux_video)
    {
        if ($mux_video->status === 'pending') {
            $mux_video->update(['status' => 'preparing']);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Poll Mux to check if the asset is ready and update our record.
     */
    public function checkStatus(MuxVideo $mux_video)
    {
        $this->syncVideoFromMux($mux_video);

        return response()->json(['status' => $mux_video->fresh()->status]);
    }

    private function syncVideoFromMux(MuxVideo $mux_video): void
    {
        if ($mux_video->status === 'ready' || !$mux_video->mux_upload_id) {
            return;
        }

        $asset = $this->mux->getAssetFromUpload($mux_video->mux_upload_id);
        if (!$asset) {
            return;
        }

        $updates = [
            'mux_asset_id'    => $asset['asset_id'],
            'mux_playback_id' => $asset['playback_id'],
            'status'          => $asset['status'],
        ];

        if (!$mux_video->registration_only && $asset['status'] === 'ready' && $asset['playback_id']) {
            $tokenData = $this->mux->generatePlaybackToken($asset['playback_id']);
            $updates['playback_token'] = $tokenData['token'];
            $updates['token_expires_at'] = $tokenData['expires_at'];
        }

        $mux_video->update($updates);
    }

    public function show(MuxVideo $mux_video)
    {
        return view('admin.mux_videos.show', ['video' => $mux_video]);
    }

    public function edit(MuxVideo $mux_video)
    {
        $contentVideos = Content::where('type', 'link')->orderBy('title')->get();
        return view('admin.mux_videos.edit', ['video' => $mux_video, 'contentVideos' => $contentVideos]);
    }

    public function update(Request $request, MuxVideo $mux_video)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'content_id'  => 'nullable|exists:contents,id',
        ]);

        $mux_video->update([
            'title'       => $request->title,
            'description' => $request->description,
            'content_id'  => $mux_video->registration_only ? null : $request->content_id,
        ]);

        return redirect()->route('admin.mux-videos.index')
            ->with('success', 'Video updated successfully.');
    }

    public function updateDisplayPosition(Request $request, MuxVideo $mux_video)
    {
        abort_if($mux_video->registration_only || !$mux_video->content, 404);
        $data = $request->validate(['position' => ['present', 'nullable', 'integer', 'between:1,65535']]);
        $mux_video->content->forceFill(['video_display_position' => $data['position']])->save();

        return back()->with('success', 'Display position saved.');
    }

    public function destroy(MuxVideo $mux_video)
    {
        DB::transaction(function () use ($mux_video) {
            $settings = RegistrationVideoSetting::lockForUpdate()->find(1);
            abort_if($settings?->mux_video_id === $mux_video->id, 409, 'Publish a replacement before deleting this video.');
            MuxVideo::query()->whereKey($mux_video->id)->delete();
        });

        if ($mux_video->mux_asset_id) {
            try {
                $this->mux->deleteAsset($mux_video->mux_asset_id);
            } catch (\Throwable $e) {
                // Log but don't block deletion
                Log::warning('Mux delete asset failed: ' . $e->getMessage());
            }
        }

        return redirect()->route('admin.mux-videos.index')
            ->with('success', 'Video deleted successfully.');
    }

    /**
     * Regenerate the signed playback token for a single video.
     */
    public function regenerateToken(MuxVideo $mux_video)
    {
        if (!$mux_video->isReady() || !$mux_video->mux_playback_id) {
            return back()->with('error', 'Video is not ready for URL regeneration.');
        }

        $tokenData = $this->mux->generatePlaybackToken($mux_video->mux_playback_id);

        $mux_video->update([
            'playback_token'  => $tokenData['token'],
            'token_expires_at' => $tokenData['expires_at'],
        ]);

        return back()->with('success', 'Playback URL regenerated successfully.');
    }

    /**
     * Bulk regenerate signed playback tokens.
     * Accepts either selected IDs or "all ready videos".
     */
    public function bulkRegenerateTokens(Request $request)
    {
        $query = MuxVideo::query()->where('status', 'ready')->whereNotNull('mux_playback_id');

        if ($request->filled('ids')) {
            $ids = array_filter(explode(',', $request->ids), fn($v) => is_numeric($v));
            $query->whereIn('id', $ids);
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, MuxVideo> $videos */
        $videos  = $query->get();
        $updated = 0;

        foreach ($videos as $video) {
            /** @var MuxVideo $video */
            try {
                $tokenData = $this->mux->generatePlaybackToken($video->mux_playback_id);
                $video->update([
                    'playback_token'  => $tokenData['token'],
                    'token_expires_at' => $tokenData['expires_at'],
                ]);
                $updated++;
            } catch (\Throwable $e) {
                Log::warning("Token regen failed for video #{$video->id}: " . $e->getMessage());
            }
        }

        return redirect()->route('admin.mux-videos.index')
            ->with('success', "Playback URLs regenerated for {$updated} video(s).");
    }

    /**
     * Webhook endpoint for Mux to notify us when an asset is ready/errored.
     */
    public function webhook(Request $request)
    {
        $secret = config('services.mux.webhook_secret');
        if (!is_string($secret) || $secret === '') {
            return response()->json(['error' => 'Webhook is unavailable'], 503);
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', (string) $request->header('Mux-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || !ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return response()->json(['error' => 'Invalid signature'], 403);
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        $valid = false;
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                $valid = true;
                break;
            }
        }
        if (!$valid) {
            return response()->json(['error' => 'Invalid signature'], 403);
        }

        $type = $request->json('type');
        $data = $request->json('data', []);
        if (!is_array($data)) {
            return response()->json(['error' => 'Invalid event data'], 422);
        }
        $id = $data['id'] ?? null;

        if (!is_string($id) || $id === '') {
            return response()->json(['ok' => true]);
        }

        if ($type === 'video.upload.asset_created') {
            $assetId = $data['asset_id'] ?? null;
            if (is_string($assetId) && $assetId !== '') {
                MuxVideo::where('mux_upload_id', $id)
                    ->whereIn('status', ['pending', 'preparing'])
                    ->update(['mux_asset_id' => $assetId, 'status' => 'preparing']);
            }
        }

        $status = match ($type) {
            'video.asset.created' => 'preparing',
            'video.asset.ready' => 'ready',
            'video.asset.errored' => 'errored',
            default => null,
        };

        if ($status !== null) {
            DB::transaction(function () use ($data, $id, $status): void {
                $video = MuxVideo::where('mux_asset_id', $id)->lockForUpdate()->first();
                $uploadId = $data['upload_id'] ?? null;
                if (!$video && is_string($uploadId) && $uploadId !== '') {
                    $video = MuxVideo::where('mux_upload_id', $uploadId)
                        ->whereNull('mux_asset_id')->lockForUpdate()->first();
                }

                if (!$video || ($video->isReady() && $status !== 'ready')
                    || ($video->status === 'errored' && $status === 'preparing')) {
                    return;
                }

                $playbackId = collect($data['playback_ids'] ?? [])->firstWhere('policy', 'signed')['id']
                    ?? $video->mux_playback_id;
                $updates = [
                    'mux_asset_id' => $id,
                    'mux_playback_id' => $playbackId,
                    'status' => $status,
                ];

                if (!$video->registration_only && $status === 'ready' && $playbackId
                    && (!$video->isReady() || $video->mux_playback_id !== $playbackId
                        || !$video->playback_token || $video->isTokenExpired())) {
                    $token = $this->mux->generatePlaybackToken($playbackId);
                    $updates['playback_token'] = $token['token'];
                    $updates['token_expires_at'] = $token['expires_at'];
                }

                $video->update($updates);
            });
        }

        return response()->json(['ok' => true]);
    }
}

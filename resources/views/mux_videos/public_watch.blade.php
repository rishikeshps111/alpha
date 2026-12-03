<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $video->title }}</title>
    <script src="https://cdn.jsdelivr.net/npm/@mux/mux-player"></script>
    <style>
        body {
            margin: 0;
            background: #111827;
            color: #f9fafb;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            max-width: 960px;
            margin: 0 auto;
            padding: 24px;
        }
        .card {
            background: #1f2937;
            border: 1px solid #374151;
            border-radius: 12px;
            padding: 16px;
        }
        .title {
            margin: 0 0 8px;
            font-size: 28px;
            line-height: 1.2;
        }
        .meta {
            margin: 0 0 16px;
            color: #9ca3af;
            font-size: 14px;
        }
        .description {
            margin-top: 16px;
            color: #d1d5db;
            white-space: pre-wrap;
        }

        .gate-form {
            max-width: 520px;
            margin: 0 auto;
        }

        .gate-input {
            width: 100%;
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid #4b5563;
            background: #111827;
            color: #f9fafb;
            margin-bottom: 12px;
        }

        .gate-btn {
            width: 100%;
            background: #16a34a;
            color: #fff;
            border: 0;
            border-radius: 8px;
            padding: 12px 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .gate-label {
            font-size: 14px;
            color: #d1d5db;
            margin-bottom: 8px;
            display: block;
        }

        .gate-error {
            color: #fca5a5;
            margin-top: 8px;
            font-size: 13px;
        }

        mux-player.no-seek {
            --seek-backward-button: none;
            --seek-forward-button: none;
            --time-range: none;
            --playback-rate-button: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1 class="title">{{ $video->title }}</h1>
            <p class="meta">Private viewing link. Expires at {{ $video->token_expires_at?->format('d M Y H:i T') }}</p>

            @if(!($is_authorized ?? false))
                <form method="POST"
                    action="{{ route('mux-videos.public-watch.authorize', ['mux_video' => $video->id, 'expires' => request()->query('expires'), 'signature' => request()->query('signature')]) }}"
                    class="gate-form">
                    @csrf
                    <label class="gate-label" for="viewer_name">Enter your name to start the video</label>
                    <input id="viewer_name" name="viewer_name" type="text" class="gate-input" maxlength="255" required autofocus>
                    <button type="submit" class="gate-btn">Submit and Play</button>
                    @error('viewer_name')
                        <div class="gate-error">{{ $message }}</div>
                    @enderror
                </form>
            @else
                <mux-player
                    id="publicMuxPlayer"
                    class="no-seek"
                    playback-id="{{ $video->mux_playback_id }}"
                    playback-token="{{ $video->playback_token }}"
                    metadata-video-title="{{ $video->title }}"
                    forward-seek-offset="0"
                    backward-seek-offset="0"
                    accent-color="#22c55e"
                    autoplay
                    style="width:100%; aspect-ratio:16/9;">
                </mux-player>
                <script>
                    const publicMuxPlayer = document.getElementById('publicMuxPlayer');
                    if (publicMuxPlayer) {
                        publicMuxPlayer.defaultMuted = false;
                        publicMuxPlayer.muted = false;
                        publicMuxPlayer.volume = 1;

                        const playPromise = publicMuxPlayer.play();
                        if (playPromise && typeof playPromise.catch === 'function') {
                            playPromise.catch(() => {});
                        }
                    }
                </script>
            @endif

            @if($video->description)
                <p class="description">{{ $video->description }}</p>
            @endif
        </div>
    </div>
</body>
</html>

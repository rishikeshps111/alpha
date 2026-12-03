@extends('admin.layouts.app')
@section('title', 'View Video')

@section('content')
<div class="pagetitle">
    <h1>{{ $video->title }}</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.mux-videos.index') }}">Videos</a></li>
            <li class="breadcrumb-item active">View Video</li>
        </ol>
    </nav>
</div>

<section class="section section-top-padding">
    <div class="row">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-body pt-4">

                    @if(!$video->isReady())
                        <div class="alert alert-warning">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                            This video is not ready yet (status: <strong>{{ $video->status }}</strong>).
                            Please check back shortly.
                        </div>
                    @elseif(!$video->playback_token || $video->isTokenExpired())
                        <div class="alert alert-danger">
                            <i class="fa-solid fa-lock me-1"></i>
                            Playback URL has expired or is not generated.
                            <form action="{{ route('admin.mux-videos.regenerate-token', $video->id) }}"
                                method="POST" class="d-inline ms-2">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-warning">
                                    <i class="fa-solid fa-rotate me-1"></i> Regenerate URL
                                </button>
                            </form>
                        </div>
                    @else
                        {{-- Mux Player --}}
                        <script src="https://cdn.jsdelivr.net/npm/@mux/mux-player"></script>
                        <div class="ratio ratio-16x9 mb-3">
                            <mux-player
                                playback-id="{{ $video->mux_playback_id }}"
                                playback-token="{{ $video->playback_token }}"
                                metadata-video-title="{{ $video->title }}"
                                accent-color="#f39c12"
                                style="width:100%;height:100%;">
                            </mux-player>
                        </div>

                        @if($video->isTokenExpired())
                            <div class="alert alert-warning mb-2">
                                <i class="fa-solid fa-clock me-1"></i> Playback URL expired.
                            </div>
                        @else
                            <p class="text-muted small">
                                <i class="fa-solid fa-clock me-1"></i>
                                Playback URL expires: <strong>{{ $video->token_expires_at->format('d M Y H:i T') }}</strong>
                            </p>
                        @endif
                    @endif

                    <hr>
                    <h5 class="mb-1">{{ $video->title }}</h5>
                    @if($video->description)
                        <p class="text-muted">{{ $video->description }}</p>
                    @endif

                    <div class="d-flex gap-2 mt-3 flex-wrap">
                        <a href="{{ route('admin.mux-videos.edit', $video->id) }}" class="btn btn-sm btn-outline-primary">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                        </a>

                        @if($video->isReady())
                        <form action="{{ route('admin.mux-videos.regenerate-token', $video->id) }}"
                            method="POST" class="d-inline"
                            onsubmit="return confirm('Regenerate playback URL for this video?')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                <i class="fa-solid fa-rotate me-1"></i> Regenerate URL
                            </button>
                        </form>
                        @endif

                        <form action="{{ route('admin.mux-videos.destroy', $video->id) }}"
                            method="POST" class="d-inline"
                            onsubmit="return confirm('Delete this video permanently?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="fa-solid fa-trash me-1"></i> Delete
                            </button>
                        </form>

                        <a href="{{ route('admin.mux-videos.index') }}" class="btn btn-sm btn-secondary">
                            <i class="fa-solid fa-arrow-left me-1"></i> Back to List
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>
@endsection

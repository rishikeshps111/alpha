@extends('admin.layouts.app')
@section('title', 'Edit Video')

@section('content')
<div class="pagetitle">
    <h1>Edit Video</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.mux-videos.index') }}">Videos</a></li>
            <li class="breadcrumb-item active">Edit Video</li>
        </ol>
    </nav>
</div>

<section class="section section-top-padding">
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body pt-4">
                    <h5 class="card-title mb-3">Edit Video Details</h5>

                    <form action="{{ route('admin.mux-videos.update', $video->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control shadow-none @error('title') is-invalid @enderror"
                                value="{{ old('title', $video->title) }}">
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control shadow-none @error('description') is-invalid @enderror"
                                rows="4">{{ old('description', $video->description) }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Content Video</label>
                            <select name="content_id" class="form-select shadow-none @error('content_id') is-invalid @enderror">
                                <option value="">--- Select Content Video ---</option>
                                @foreach($contentVideos as $cv)
                                    <option value="{{ $cv->id }}" {{ old('content_id', $video->content_id) == $cv->id ? 'selected' : '' }}>
                                        {{ $cv->title }}
                                    </option>
                                @endforeach
                            </select>
                            @error('content_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        {{-- Read-only status info --}}
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <div>
                                @if($video->status === 'ready')
                                    <span class="badge bg-success fs-6">Ready</span>
                                @elseif($video->status === 'preparing')
                                    <span class="badge bg-warning text-dark fs-6">Preparing</span>
                                @elseif($video->status === 'errored')
                                    <span class="badge bg-danger fs-6">Errored</span>
                                @else
                                    <span class="badge bg-secondary fs-6">Pending</span>
                                @endif
                            </div>
                        </div>

                        @if($video->mux_asset_id)
                        <div class="mb-3">
                            <label class="form-label">Mux Asset ID</label>
                            <input type="text" class="form-control shadow-none" value="{{ $video->mux_asset_id }}" readonly>
                        </div>
                        @endif

                        @if($video->token_expires_at)
                        <div class="mb-3">
                            <label class="form-label">Playback URL Expires At</label>
                            <input type="text" class="form-control shadow-none"
                                value="{{ $video->token_expires_at->format('d M Y H:i T') }} {{ $video->isTokenExpired() ? '(EXPIRED)' : '' }}"
                                readonly>
                        </div>
                        @endif

                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                        </button>
                        <a href="{{ route('admin.mux-videos.index') }}" class="btn btn-secondary ms-2">Cancel</a>

                        @if($video->isReady())
                        <a href="{{ route('admin.mux-videos.show', $video->id) }}" class="btn btn-info ms-2">
                            <i class="fa-solid fa-play me-1"></i> View Video
                        </a>
                        @endif
                    </form>

                    @if (!$video->registration_only && $video->content)
                        <hr>
                        <form action="{{ route('admin.mux-videos.display-position', $video) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <label for="display-position" class="form-label">Display Position</label>
                            <p class="small text-muted">Position 1 appears first in the app. Leave blank to use the default order.</p>
                            <div class="d-flex gap-2 align-items-start">
                                <input id="display-position" name="position" type="number" min="1" max="65535"
                                    class="form-control w-auto @error('position') is-invalid @enderror"
                                    value="{{ old('position', $video->content->video_display_position) }}">
                                <button type="submit" class="btn btn-primary">Save Position</button>
                            </div>
                            @error('position')<div class="text-danger small">{{ $message }}</div>@enderror
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

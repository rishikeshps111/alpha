@extends('admin.layouts.app')
@section('title', 'Upload Video')

@section('content')
<div class="pagetitle">
    <h1>Upload Video</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.mux-videos.index') }}">Videos</a></li>
            <li class="breadcrumb-item active">Upload Video</li>
        </ol>
    </nav>
</div>

<section class="section section-top-padding">
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body pt-4">

                    {{-- Step 1: Metadata form --}}
                    <div id="metaStep">
                        <h5 class="card-title mb-3">Video Details</h5>
                        <div class="mb-3">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" id="videoTitle" class="form-control shadow-none" placeholder="Enter video title">
                            <div class="invalid-feedback" id="titleError"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea id="videoDescription" class="form-control shadow-none" rows="3" placeholder="Optional description"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Content Video</label>
                            <select id="contentId" class="form-select shadow-none">
                                <option value="">--- Select Content Video ---</option>
                                @foreach($contentVideos as $cv)
                                    <option value="{{ $cv->id }}">{{ $cv->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Video File <span class="text-danger">*</span></label>
                            <input type="file" id="videoFile" class="form-control shadow-none" accept="video/*">
                            <div class="form-text">Supported formats: MP4, MOV, MKV, AVI, etc.</div>
                            <div class="invalid-feedback" id="fileError"></div>
                        </div>
                        <button type="button" id="startUploadBtn" class="btn btn-primary">
                            <i class="fa-solid fa-upload me-1"></i> Upload Video
                        </button>
                        <a href="{{ route('admin.mux-videos.index') }}" class="btn btn-secondary ms-2">Cancel</a>
                    </div>

                    {{-- Upload progress --}}
                    <div id="uploadStep" style="display:none;">
                        <h5 class="card-title mb-3">Uploading to Mux…</h5>
                        <div class="progress mb-3" style="height:22px;">
                            <div id="uploadProgress" class="progress-bar progress-bar-striped progress-bar-animated"
                                role="progressbar" style="width:0%">0%</div>
                        </div>
                        <p class="text-muted" id="uploadStatusText">Preparing upload…</p>
                    </div>

                    {{-- Processing / Done --}}
                    <div id="processingStep" style="display:none;">
                        <div class="alert alert-success">
                            <i class="fa-solid fa-circle-check me-1"></i>
                            Video uploaded successfully! Mux is now processing it.
                            <br>
                            <strong>It will be ready in a few minutes.</strong> You can view its status in the
                            <a href="{{ route('admin.mux-videos.index') }}">Videos list</a>.
                        </div>
                        <a href="{{ route('admin.mux-videos.index') }}" class="btn btn-primary mt-2">
                            Go to Videos List
                        </a>
                    </div>

                    {{-- Error --}}
                    <div id="errorStep" style="display:none;" class="alert alert-danger"></div>

                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    const csrfToken = '{{ csrf_token() }}';

    document.getElementById('startUploadBtn').addEventListener('click', async function () {
        const title = document.getElementById('videoTitle').value.trim();
        const description = document.getElementById('videoDescription').value.trim();
        const content_id = document.getElementById('contentId').value;
        const file = document.getElementById('videoFile').files[0];

        // Validate
        let valid = true;
        if (!title) {
            document.getElementById('videoTitle').classList.add('is-invalid');
            document.getElementById('titleError').textContent = 'Title is required.';
            valid = false;
        } else {
            document.getElementById('videoTitle').classList.remove('is-invalid');
        }
        if (!file) {
            document.getElementById('videoFile').classList.add('is-invalid');
            document.getElementById('fileError').textContent = 'Please select a video file.';
            valid = false;
        } else {
            document.getElementById('videoFile').classList.remove('is-invalid');
        }
        if (!valid) return;

        // Show progress
        document.getElementById('metaStep').style.display = 'none';
        document.getElementById('uploadStep').style.display = 'block';
        document.getElementById('uploadStatusText').textContent = 'Creating upload URL…';

        try {
            // 1. Create record + get Mux upload URL
            const metaResp = await fetch('{{ route('admin.mux-videos.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ title, description, content_id }),
            });

            if (!metaResp.ok) {
                const err = await metaResp.json();
                throw new Error(err.message || 'Failed to create upload.');
            }

            const { upload_url, video_id } = await metaResp.json();

            // 2. Upload file directly to Mux
            document.getElementById('uploadStatusText').textContent = 'Uploading video to Mux…';

            await new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open('PUT', upload_url);
                xhr.setRequestHeader('Content-Type', file.type || 'video/mp4');

                xhr.upload.addEventListener('progress', (e) => {
                    if (e.lengthComputable) {
                        const pct = Math.round((e.loaded / e.total) * 100);
                        document.getElementById('uploadProgress').style.width = pct + '%';
                        document.getElementById('uploadProgress').textContent = pct + '%';
                    }
                });

                xhr.onload = () => {
                    if (xhr.status >= 200 && xhr.status < 300) {
                        resolve();
                    } else {
                        reject(new Error('Upload to Mux failed (HTTP ' + xhr.status + ')'));
                    }
                };

                xhr.onerror = () => reject(new Error('Network error during upload.'));
                xhr.send(file);
            });

            // 3. Notify our backend upload is complete
            await fetch(`/admin/mux-videos/${video_id}/upload-complete`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
            });

            document.getElementById('uploadStep').style.display = 'none';
            document.getElementById('processingStep').style.display = 'block';

        } catch (err) {
            document.getElementById('uploadStep').style.display = 'none';
            const errorDiv = document.getElementById('errorStep');
            errorDiv.style.display = 'block';
            errorDiv.innerHTML = '<i class="fa-solid fa-circle-xmark me-1"></i> ' + err.message +
                '<br><a href="{{ route('admin.mux-videos.create') }}" class="btn btn-sm btn-secondary mt-2">Try Again</a>';
        }
    });
</script>
@endsection

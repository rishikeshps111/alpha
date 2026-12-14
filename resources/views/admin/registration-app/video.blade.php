<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5 mt-3">Experience Centre video</h2>
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        <p>Published video: <strong>{{ $activeVideo?->title ?? 'None' }}</strong></p>

        <form id="registration-video-upload" class="d-flex flex-wrap align-items-end gap-2 mb-3">
            <div>
                <label for="registration-video-title" class="form-label">Video title</label>
                <input id="registration-video-title" name="title" class="form-control" required maxlength="255">
            </div>
            <div>
                <label for="registration-video-file" class="form-label">Video file</label>
                <input id="registration-video-file" type="file" accept="video/*" class="form-control" required>
            </div>
            <button class="btn btn-primary" type="submit">Upload Video</button>
        </form>

        <div class="d-flex flex-wrap gap-2 align-items-end">
            <form method="POST" action="{{ route('admin.registration-app.video.activate') }}" class="d-flex gap-2 align-items-end">
                @csrf
                <div>
                    <label for="registration-ready-video" class="form-label">Ready videos</label>
                    <select id="registration-ready-video" class="form-select" name="video_id" required>
                        <option value="">Select video</option>
                        @foreach($registrationVideos as $video)
                            @if($video->isReady() && $video->mux_playback_id)
                                <option value="{{ $video->id }}">{{ $video->title }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-success" type="submit">Publish</button>
            </form>
            @if((int) auth('admin')->user()?->role_id === \App\Models\Role::PRIMARY_ROLE_ID)
                <form id="registration-video-delete-form" method="POST" action="{{ route('admin.registration-app.video.destroy', '__id__') }}">
                    @csrf
                    @method('DELETE')
                    <button id="registration-video-delete" class="btn btn-danger" type="button">Delete</button>
                </form>
            @endif
        </div>

        @foreach($registrationVideos as $video)
            @if(in_array($video->status, ['pending', 'preparing'], true))
                <div class="mt-2">
                    {{ $video->title }} · {{ ucfirst($video->status) }}
                    <button type="button" class="btn btn-sm btn-outline-secondary registration-check-video"
                            data-url="{{ route('admin.mux-videos.check-status', $video) }}">Check status</button>
                </div>
            @elseif(!$video->isReady())
                <div class="mt-2">{{ $video->title }} · {{ ucfirst($video->status) }}</div>
            @endif
        @endforeach
        <p id="registration-video-status" class="mb-0 mt-2" role="status"></p>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('registration-video-upload');
    const message = document.getElementById('registration-video-status');
    const csrf = @json(csrf_token());
    const button = form.querySelector('button');
    const completeUrl = @json(route('admin.mux-videos.upload-complete', '__id__'));
    const statusUrl = @json(route('admin.mux-videos.check-status', '__id__'));
    const deleteButton = document.getElementById('registration-video-delete');

    deleteButton?.addEventListener('click', async () => {
        const select = document.getElementById('registration-ready-video');
        if (!select.value) {
            message.textContent = 'Select a ready video to delete.';
            return;
        }
        const title = select.selectedOptions[0].textContent;
        const result = await Swal.fire({title: 'Delete video?', text: 'Permanently delete "' + title + '"? This will also unpublish it if it is currently published.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#dc3545'});
        if (!result.isConfirmed) return;
        deleteButton.disabled = true;
        const deleteForm = document.getElementById('registration-video-delete-form');
        deleteForm.action = @json(route('admin.registration-app.video.destroy', '__id__')).replace('__id__', encodeURIComponent(select.value));
        deleteForm.submit();
    });

    async function call(url, data) {
        const headers = {'Accept':'application/json', 'X-CSRF-TOKEN':csrf, 'Content-Type':'application/json'};
        const response = await fetch(url, data ? {method:'POST', headers, body: JSON.stringify(data)} : {headers});
        if (!response.ok) {
            const result = await response.json().catch(() => ({}));
            if (result.code === 'VIDEO_STORAGE_FULL') {
                throw new Error('Video storage is full. Ask your administrator to free up space before uploading.');
            }
            throw new Error('Unable to upload or check the video. Please try again.');
        }
        return response.json();
    }

    async function check(url) {
        const {status} = await call(url);
        if (status === 'ready') {
            message.textContent = 'Video ready. Reloading the ready video list…';
            window.location.reload();
        } else {
            message.textContent = 'Video status: ' + status;
        }
        return status;
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        button.disabled = true;
        try {
            message.textContent = 'Starting upload…';
            const file = document.getElementById('registration-video-file').files[0];
            const {upload_url, video_id} = await call(@json(route('admin.mux-videos.store')), {
                title: form.elements.title.value,
                registration_only: true
            });
            message.textContent = 'Uploading video…';
            const upload = await fetch(upload_url, {method:'PUT', body:file, headers:{'Content-Type':file.type || 'application/octet-stream'}});
            if (!upload.ok) throw new Error('The video upload failed. Select the file and retry.');
            await call(completeUrl.replace('__id__', video_id), {});
            for (let attempt = 0; attempt < 12; attempt++) {
                await new Promise(resolve => setTimeout(resolve, 5000));
                const status = await check(statusUrl.replace('__id__', video_id));
                if (status !== 'pending' && status !== 'preparing') return;
            }
            message.textContent = 'Your video is still processing. Check its status again in a few minutes.';
        } catch (error) {
            message.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });

    document.querySelectorAll('.registration-check-video').forEach(button => {
        button.addEventListener('click', () => check(button.dataset.url).catch(error => { message.textContent = error.message; }));
    });
})();
</script>

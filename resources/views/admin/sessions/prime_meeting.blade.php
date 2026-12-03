@extends('admin.layouts.app')

@section('content')
<div class="pagetitle">
    <h1>Prime Meeting Settings</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Session Management</li>
            <li class="breadcrumb-item active">Prime Meeting</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="main-table-container p-4">
                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif
                <form action="{{ route('admin.sessions.call-visibility', 'prime') }}" method="POST" class="d-flex align-items-center justify-content-between border rounded p-3 mb-4">@csrf @method('PATCH')<div><strong>Show Prime Meeting in app</strong><div class="small text-muted">Hides the whole section for all app users.</div></div><input type="hidden" name="visible" value="0"><div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="visible" value="1" {{ (\App\Models\GeneralSetting::first()?->prime_meeting_visible ?? true) ? 'checked' : '' }} onchange="this.form.submit()"></div></form>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="d-flex justify-content-end mb-3">
                    <a href="{{ route('admin.sessions.prime-meeting.attendance') }}" class="btn btn-outline-primary">
                        <i class="fa-solid fa-clipboard-check me-2"></i>View Attendance
                    </a>
                </div>

                <form action="{{ route('admin.sessions.prime-meeting.save') }}" method="POST" class="row o-f-inp">
                    @csrf
                    
                    <div class="mb-3 col-lg-12">
                        <label class="form-label fw-bold">Zoom Meeting Link <span class="text-danger">*</span></label>
                        <input type="url" name="zoom_link" class="form-control" value="{{ old('zoom_link', $meeting->zoom_link ?? '') }}" placeholder="https://zoom.us/j/..." required>
                        @error('zoom_link') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-3 col-lg-6">
                        <label class="form-label fw-bold">Meeting Time <span class="text-danger">*</span></label>
                        <input type="time" name="meeting_time" class="form-control" value="{{ old('meeting_time', $meeting->meeting_time ?? '') }}" required>
                        @error('meeting_time') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-3 col-lg-6"><label class="form-label fw-bold" for="animation-start">Animation Start Time (IST)</label><input type="time" id="animation-start" name="animation_start_time" class="form-control" value="{{ old('animation_start_time', $meeting?->animation_start_time ? substr($meeting->animation_start_time, 0, 5) : '') }}"><small class="text-muted">Animation runs from this time until the meeting starts. Leave blank to disable it.</small></div>

                    <div class="mb-3 col-lg-12">
                        <label class="form-label fw-bold" for="attendance-checkpoint-time">Attendance Bubble and Alarm Time (IST)</label>
                        <small class="d-block text-muted mb-2">Confirming the attendance bubble records 100% attendance. Leave blank to use 7:50 PM.</small>
                        @php($checkpointTime = $meeting ? app(\App\Services\SessionCheckpointService::class)->timesFor($meeting)[0] : \App\Services\SessionCheckpointService::DEFAULT_TIMES[0])
                        <div class="row">
                            <div class="col-md-3 mb-2"><input id="attendance-checkpoint-time" type="time" name="attendance_checkpoint_times[]" class="form-control" value="{{ old('attendance_checkpoint_times.0', $checkpointTime) }}"></div>
                        </div>
                        @error('attendance_checkpoint_times') <small class="text-danger">{{ $message }}</small> @enderror
                        @error('attendance_checkpoint_times.*') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>
                    <div class="col-lg-12 mt-3">
                        <button type="submit" class="submit-btn" style="border: none; padding: 10px 25px; font-weight: bold; border-radius: 4px;"><i class="fa-solid fa-floppy-disk me-2"></i>Save Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

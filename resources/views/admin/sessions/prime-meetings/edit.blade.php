@extends('admin.layouts.app')

@section('content')
<div class="pagetitle">
    <h1>Edit Morning Meeting Link</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.sessions.prime-meetings.index') }}">Morning Meeting Link</a></li>
            <li class="breadcrumb-item active">Edit</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="main-table-container p-4">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.sessions.prime-meetings.update', $meeting->id) }}" method="POST" class="row o-f-inp">
                    @csrf
                    @method('PUT')

                    <div class="mb-3 col-lg-12">
                        <label class="form-label fw-bold">Select User <span class="text-danger">*</span></label>
                        <select name="user_id" class="form-select" required>
                            <option value="">--Select User--</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ ($meeting->user_id == $user->id || old('user_id') == $user->id) ? 'selected' : '' }}>
                                    {{ $user->name }} ({{ $user->distributor_id }}) - {{ $user->email }}
                                </option>
                            @endforeach
                        </select>
                        @error('user_id') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-3 col-lg-12">
                        <label class="form-label fw-bold">Zoom Meeting Link <span class="text-danger">*</span></label>
                        <input type="url" name="zoom_link" class="form-control" value="{{ old('zoom_link', $meeting->zoom_link) }}" placeholder="https://zoom.us/j/..." required>
                        @error('zoom_link') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-3 col-lg-6">
                        <label class="form-label fw-bold">Meeting Time <span class="text-danger">*</span></label>
                        <input type="time" name="meeting_time" class="form-control" value="{{ old('meeting_time', $meeting->meeting_time) }}" required>
                        @error('meeting_time') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="col-lg-12 mt-3">
                        <a href="{{ route('admin.sessions.prime-meetings.index') }}" class="btn btn-secondary me-2">
                            <i class="fa-solid fa-times me-2"></i>Cancel
                        </a>
                        <button type="submit" class="submit-btn" style="border: none; padding: 10px 25px; font-weight: bold; border-radius: 4px;">
                            <i class="fa-solid fa-floppy-disk me-2"></i>Update Link
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

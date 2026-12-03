@extends('admin.layouts.app')

@section('title', 'Edit Supplements Alarm')

@section('content')
<h5>Edit Supplements Alarm</h5>

<div class="main-table-container">
    <form action="{{ route('admin.supplements-alarms.update', $supplementAlarm->id) }}" method="POST" class="row o-f-inp">
        @csrf

        <div class="mb-3 col-lg-4">
            <label>Session Title <span class="text-danger">*</span></label>
            <select name="session_title_id" class="form-select shadow-none">
                <option value="">Select Session</option>
                @foreach($sessionTitles as $sessionTitle)
                    <option value="{{ $sessionTitle->id }}" {{ (string) old('session_title_id', $supplementAlarm->session_title_id) === (string) $sessionTitle->id ? 'selected' : '' }}>{{ $sessionTitle->name }}</option>
                @endforeach
            </select>
            @error('session_title_id') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-4">
            <label>Select User <span class="text-danger">*</span></label>
            <select name="user_id" class="form-select shadow-none">
                <option value="">Select User</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ (string) old('user_id', $supplementAlarm->user_id) === (string) $user->id ? 'selected' : '' }}>
                        {{ $user->name }}{{ $user->distributor_id ? ' (' . $user->distributor_id . ')' : '' }}
                    </option>
                @endforeach
            </select>
            @error('user_id') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-4">
            <label>Session Time <span class="text-danger">*</span></label>
            <input type="time" name="session_time" class="form-control shadow-none" value="{{ old('session_time', $supplementAlarm->session_time) }}">
            @error('session_time') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-12">
            <label>Description</label>
            <textarea name="description" class="form-control shadow-none" rows="4">{{ old('description', $supplementAlarm->description) }}</textarea>
            @error('description') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-4">
            <label class="form-label d-block">Status</label>

            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="status" id="alarm_edit_status_active" value="Active" {{ old('status', $supplementAlarm->status) === 'Active' ? 'checked' : '' }}>
                <label class="form-check-label" for="alarm_edit_status_active">Active</label>
            </div>

            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="status" id="alarm_edit_status_inactive" value="Inactive" {{ old('status', $supplementAlarm->status) === 'Inactive' ? 'checked' : '' }}>
                <label class="form-check-label" for="alarm_edit_status_inactive">Inactive</label>
            </div>

            @error('status') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="col-lg-12">
            <button type="submit" class="submit-btn">Submit</button>
        </div>
    </form>
</div>
@endsection
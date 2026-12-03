@extends('admin.layouts.app')

@section('content')
    <h5>Session Settings</h5>

    <div class="main-table-container">
        <form action="{{ route('admin.session.settings.update') }}" method="POST" enctype="multipart/form-data" class="row o-f-inp">
            @csrf

            <!--<div class="mb-3 col-lg-4">-->
            <!--    <label>Session Time <span class="text-danger">*</span></label>-->
            <!--     <input type="time" name="session_time" class="form-control shadow-none" value="{{ old('session_time',$setting->session_time) }}">-->
            <!--    @error('session_time') <small style="color:red;">{{ $message }}</small> @enderror-->
            <!--</div>-->

            <div class="mb-3 col-lg-4">
                <label>Reminder Before (mins) <span class="text-danger">*</span></label>
                 <input type="number" name="reminder_before" class="form-control shadow-none" value="{{ old('reminder_before',$setting->reminder_before) }}">
                @error('reminder_before') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-4">
                <label>Reminder After (mins) <span class="text-danger">*</span></label>
                <input type="number" name="reminder_after" class="form-control shadow-none" value="{{ old('reminder_after',$setting->reminder_after) }}">
                
                @error('reminder_after') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-4">
                <label>Crown Attendance Opens At (IST) <span class="text-danger">*</span></label>
                <input type="time" name="crown_attendance_open_time" class="form-control shadow-none"
                    value="{{ old('crown_attendance_open_time', \Carbon\Carbon::parse($setting?->crown_attendance_open_time ?? '21:30:00')->format('H:i')) }}">
                @if ($override = app(\App\Services\DailyLevelService::class)->environmentOpenTime())
                    <small class="text-muted">Active time is {{ $override }} IST from the environment. The saved time applies when the override is cleared.</small>
                @else
                    <small class="text-muted">This time controls both the Crown Attendance opening time and its daily reminder notification.</small>
                @endif
                @error('crown_attendance_open_time') <small style="color:red;">{{ $message }}</small> @enderror
            </div>
            
            <div class="mb-3 col-lg-4">
                <label>Reminder After (mins) <span class="text-danger">*</span></label>
                <input type="number" name="reminder_after2" class="form-control shadow-none" value="{{ old('reminder_after2',$setting->reminder_after2) }}">
                
                @error('reminder_after2') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

             <div class="col-md-4 mb-3">
                <label>Attendance Rule <span class="text-danger">*</span></label>
                <select name="attendance_rule" class="form-control">
                    <option value="">Select Rule</option>
                    <option value="strict" {{ ($setting->attendance_rule ?? '') == 'strict' ? 'selected' : '' }}>Strict</option>
                    <option value="flexible" {{ ($setting->attendance_rule ?? '') == 'flexible' ? 'selected' : '' }}>Flexible</option>
                    <option value="grace" {{ ($setting->attendance_rule ?? '') == 'grace' ? 'selected' : '' }}>Grace Period</option>
                </select>
            </div>           

           <div class="col-lg-12">
                <button type="submit" class="submit-btn">Save</button>
           </div>
        </form>
    </div>
@endsection
@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

@endsection



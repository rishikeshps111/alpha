@extends('admin.layouts.app')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <h5>Edit {{ $pageLabel }}</h5>

    <div class="main-table-container">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form action="{{ route($routePrefix . '.update', $session->id) }}" method="POST" class="row o-f-inp"
            enctype="multipart/form-data">
            @csrf

            <div class="mb-3 col-lg-4">
                <label>Session Name</label>
                <input type="text" name="session_name" class="form-control"
                    value="{{ old('session_name', $session->session_name) }}">
                @error('session_name') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-4">
                <label>From Time <span class="text-danger">*</span></label>
                <input type="time" name="from_time" class="form-control"
                    value="{{ old('from_time', $session->from_time) }}">
                @error('from_time') <small class="text-danger">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-4">
                <label>To Time <span class="text-danger">*</span></label>
                <input type="time" name="to_time" class="form-control" value="{{ old('to_time', $session->to_time) }}">
                @error('to_time') <small class="text-danger">{{ $message }}</small> @enderror
            </div>

            @if($showMinAttendance)
                <div class="mb-3 col-lg-4">
                    <label>Minimum Attendance Minutes <span class="text-danger">*</span></label>
                    <input type="number" name="min_attendance_minutes" min="0" class="form-control"
                        value="{{ old('min_attendance_minutes', $session->min_attendance_minutes ?? 0) }}">
                    <small class="text-muted">Cannot be greater than the session duration. Set 0 to disable this check.</small>
                    @error('min_attendance_minutes') <small class="text-danger">{{ $message }}</small> @enderror
                </div>
            @endif

            <div class="mb-3 col-lg-4">
                <label>Day <span class="text-danger">*</span></label>
                @php
                    $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    $selectedDays = old('day', $session->day ?? []);
                @endphp

                <select name="day[]" class="form-control select2" multiple>
                    @foreach($days as $day)
                        <option value="{{ $day }}" {{ in_array($day, $selectedDays) ? 'selected' : '' }}>
                            {{ $day }}
                        </option>
                    @endforeach
                </select>

                @error('day') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-4">
                @if($showZoomUrls)
                    <label>Zoom Meeting</label>
                    <input type="text" class="form-control"
                        value="{{ $session->zoom_meeting_id ? 'Meeting synced. Personal links are prepared by cron.' : 'Meeting will be generated on save' }}"
                        readonly>
                    @error('zoom') <small style="color:red;">{{ $message }}</small> @enderror
                @else
                    <label>Zoom Meeting Link</label>
                    <input type="text" name="zoom_link" class="form-control"
                        value="{{ old('zoom_link', $session->zoom_link) }}" placeholder="https://...">
                    @error('zoom_link') <small style="color:red;">{{ $message }}</small> @enderror
                @endif
            </div>

            <div class="mb-3 col-lg-4">
                <label>Status</label>
                <select name="status" class="form-select">
                    <option value="1" {{ $session->status == 1 ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ $session->status == 0 ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-12">
                <label>Remarks </label>
                <textarea name="remarks" class="form-control">{{old('remarks', $session->remarks)}}</textarea>
                @error('remarks') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="col-lg-12">
                <button type="submit" class="submit-btn">Save</button>
            </div>
        </form>
    </div>
@endsection
@section('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function () {

            // Initialize Select2
            $('.select2').select2({
                placeholder: "Select Day",
                allowClear: true,
                width: '100%'
            });

            const fromTimeInput = document.querySelector('input[name="from_time"]');
            const toTimeInput = document.querySelector('input[name="to_time"]');
            const minAttendanceInput = document.querySelector('input[name="min_attendance_minutes"]');

            if (!minAttendanceInput) {
                return;
            }

            const updateMinAttendanceCap = () => {
                if (!fromTimeInput.value || !toTimeInput.value) {
                    minAttendanceInput.removeAttribute('max');
                    return;
                }

                const [fromHour, fromMinute] = fromTimeInput.value.split(':').map(Number);
                const [toHour, toMinute] = toTimeInput.value.split(':').map(Number);
                const duration = ((toHour * 60) + toMinute) - ((fromHour * 60) + fromMinute);

                if (duration > 0) {
                    minAttendanceInput.max = duration;

                    if (Number(minAttendanceInput.value) > duration) {
                        minAttendanceInput.value = duration;
                    }

                    return;
                }

                minAttendanceInput.removeAttribute('max');
            };

            fromTimeInput.addEventListener('change', updateMinAttendanceCap);
            toTimeInput.addEventListener('change', updateMinAttendanceCap);
            updateMinAttendanceCap();

        });
    </script>

@endsection

@extends('admin.layouts.app')

@section('title', 'Day Reminder')

@section('content')
<h5>Day Reminder</h5>

<div class="main-table-container">
    <form id="day-reminders-form" action="{{ route('admin.day-reminders.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        @foreach (['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $day)
            @php($reminder = $reminders->get($day))
            <div class="row align-items-center py-3 border-bottom">
                <div class="col-md-2 fw-bold">{{ $day }}</div>
                <div class="col-md-4">
                    <input type="file" class="form-control day-reminder-image" name="images[{{ $day }}]" accept="image/jpeg,image/png,image/webp" data-preview="preview-{{ strtolower($day) }}">
                    @error("images.{$day}")
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>
                <div class="col-md-6">
                    <img id="preview-{{ strtolower($day) }}" src="{{ $reminder?->image ? asset($reminder->image) : '' }}" alt="{{ $day }} reminder preview" class="img-thumbnail {{ $reminder?->image ? '' : 'd-none' }}" style="max-height: 130px; max-width: 260px;">
                    <span class="text-muted {{ $reminder?->image ? 'd-none' : '' }}">No image selected</span>
                </div>
            </div>
        @endforeach

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Submit</button>
            <button type="button" id="cancel-day-reminders" class="btn btn-secondary">Cancel</button>
        </div>
    </form>
</div>
@endsection

@section('javascript')
<script>
    (function () {
        var hasChanges = false;
        var form = document.getElementById('day-reminders-form');

        document.querySelectorAll('.day-reminder-image').forEach(function (input) {
            input.addEventListener('change', function () {
                hasChanges = true;
                var preview = document.getElementById(input.dataset.preview);
                var placeholder = preview.nextElementSibling;
                var file = input.files[0];

                if (!file) {
                    return;
                }

                preview.src = URL.createObjectURL(file);
                preview.classList.remove('d-none');
                placeholder.classList.add('d-none');
            });
        });

        form.addEventListener('submit', function () {
            hasChanges = false;
        });

        document.getElementById('cancel-day-reminders').addEventListener('click', function () {
            if (hasChanges) {
                window.onbeforeunload = function () { return ''; };
            }
            window.location.reload();
        });
    }());
</script>
@endsection

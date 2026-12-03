@extends('admin.layouts.app')
@section('content')
<div class="pagetitle"><h1>Announcement Notifications</h1></div><div class="main-table-container">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<p>Active announcements appear in the app notification inbox. Updating an announcement creates a new notification. The original Announcements module is separate.</p>
@php($forms = collect([null])->concat($notices->items()))
@foreach($forms as $notice)
<div class="card p-3 mb-3"><h5 class="text-dark">{{ $notice ? 'Edit Announcement Notification' : 'Add Announcement Notification' }}</h5>
<form method="POST" action="{{ $notice ? route('admin.announcement-notices.update', $notice) : route('admin.announcement-notices.store') }}">@csrf @if($notice) @method('PUT') @endif
<label class="form-label">Title<input aria-label="Title" class="form-control" name="title" required maxlength="255" value="{{ $notice?->title }}"></label>
<div><label class="form-label w-100">Short Description<textarea class="form-control" name="short_description" required maxlength="2000">{{ $notice?->short_description }}</textarea></label></div>
<div><label class="form-label">Date and Time (IST)<input type="datetime-local" name="display_datetime" class="form-control" value="{{ $notice?->display_datetime }}"></label><p class="text-muted">For a one-time announcement, this is the IST delivery date and time and is also shown in the notification message. Leave it blank for immediate delivery.</p></div>
<fieldset class="mb-3"><legend class="fs-6">Recurring delivery schedule (IST)</legend><p class="text-muted mb-1">Select one or more weekdays and a time to send this notification. Leave all weekdays unselected for immediate delivery (existing behaviour).</p><div class="d-flex flex-wrap gap-3">@foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $number => $weekday)<label class="form-check-label"><input class="form-check-input" type="checkbox" name="delivery_weekdays[]" value="{{ $number }}" @checked(in_array($number, $notice?->delivery_weekdays ?? [], true))> {{ $weekday }}</label>@endforeach</div><label class="form-label mt-2">Delivery Time (IST)<input type="time" name="delivery_time" class="form-control" value="{{ $notice?->delivery_time ? substr($notice->delivery_time, 0, 5) : '' }}"></label></fieldset>
<label class="form-label">Status<select class="form-select" name="is_active"><option value="1" @selected(!$notice || $notice->is_active)>Active</option><option value="0" @selected($notice && !$notice->is_active)>Inactive</option></select></label><div><button class="btn btn-primary">{{ $notice ? 'Save Changes' : 'Add Announcement' }}</button></div></form>
@if($notice)<form class="mt-2" method="POST" action="{{ route('admin.announcement-notices.destroy', $notice) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger">Delete</button></form>@endif
</div>@endforeach
{{ $notices->links('pagination::bootstrap-5') }}</div>
@endsection

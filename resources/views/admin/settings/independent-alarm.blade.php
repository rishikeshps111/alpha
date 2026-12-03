@extends('admin.layouts.app')
@section('content')
<div class="pagetitle"><h1>Independent Daily Alarms</h1></div><div class="main-table-container">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<p>Add multiple daily times in IST. Only users in the selected skill levels receive each alarm in the app.</p>
@foreach(collect([null])->concat($alarms) as $alarm)
<div class="card p-3 mb-3"><h5 class="text-dark">{{ $alarm ? 'Edit Alarm' : 'Add Daily Alarm' }}</h5>
<form method="POST" action="{{ $alarm ? route('admin.independent-alarm.edit', $alarm) : route('admin.independent-alarm.update') }}">@csrf @if($alarm) @method('PUT') @endif
<div class="row g-3"><div class="col-md-5"><label class="form-label">Title<input class="form-control" name="title" value="{{ $alarm?->title }}" maxlength="255" required></label></div>
<div class="col-md-3"><label class="form-label">Time (IST)<input class="form-control" type="time" name="alarm_time" value="{{ $alarm ? substr($alarm->alarm_time,0,5) : '' }}" required></label></div>
<div class="col-md-3"><label class="form-label">Status<select class="form-select" name="enabled"><option value="1" @selected(!$alarm || $alarm->enabled)>ON</option><option value="0" @selected($alarm && !$alarm->enabled)>OFF</option></select></label></div></div>
<fieldset class="mb-3"><legend class="fs-6">Skill Levels</legend>@foreach($skillLevels as $skill)<label class="me-3"><input type="checkbox" name="skill_level_ids[]" value="{{ $skill->id }}" @checked(in_array($skill->id, $alarm?->skill_level_ids ?? []))> {{ $skill->name }}</label>@endforeach</fieldset>
<button class="btn btn-primary">{{ $alarm ? 'Save Alarm' : 'Add Alarm' }}</button></form>
@if($alarm)<form class="mt-2" method="POST" action="{{ route('admin.independent-alarm.destroy', $alarm) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger">Delete Alarm</button></form>@endif</div>
@endforeach</div>
@endsection

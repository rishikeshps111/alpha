@extends('admin.layouts.app')
@section('content')
<div class="pagetitle"><h1>Edit Day {{ $level->number }}</h1></div>
<section class="section dashboard section-top-padding"><div class="main-table-container">
    @if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('admin.daily-levels.update', $level) }}">@csrf @method('PUT')
        <div class="row mb-3">
        <div class="col-md-4"><label class="form-label" for="is_active">Status</label><select class="form-select" name="is_active" id="is_active"><option value="0" @selected(!old('is_active', $level->is_active))>Draft</option><option value="1" @selected(old('is_active', $level->is_active))>Published</option></select></div></div>
        @for($i = 0; $i < 10; $i++)
        <div class="row border-bottom pb-3 mb-3"><div class="col-md-9"><label class="form-label" for="question-{{ $i }}">Question {{ $i + 1 }}</label><textarea class="form-control" id="question-{{ $i }}" name="questions[{{ $i }}][text]" maxlength="1000" required>{{ old("questions.$i.text", $level->questions[$i]['text'] ?? '') }}</textarea></div>
        <div class="col-md-3 align-self-center">{{ $i < 7 ? 'Experience question' : 'Day completion question' }}</div></div>
        @endfor
        <p class="text-muted">Questions 1–7: 0–4 Yes = Low Tracking, 5–6 = Moderate, 7 = High. Any Yes in questions 8–10 completes the Day. Changes apply to future attempts only.</p>
        <button class="btn btn-primary" type="submit">Save Day</button> <a class="btn btn-secondary" href="{{ route('admin.daily-levels.index') }}">Cancel</a>
    </form>
</div></section>
@endsection

@extends('admin.layouts.app')
@section('content')
<div class="pagetitle"><h1>Preview Day Import</h1></div>
<section class="section"><div class="main-table-container">
<p>Only the Days listed below will change. Attempts, experience and reports will be preserved.</p>
@foreach($rows as $row)
<h3>Day {{ $row['day'] }} — {{ $row['status'] ?: 'Keep current status' }}</h3>
<ol>@foreach($row['questions'] as $question)<li>{{ $question['text'] }}</li>@endforeach</ol>
@endforeach
<form method="POST" action="{{ route('admin.daily-levels.import.confirm') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<button type="submit" class="btn btn-primary">Confirm Import</button>
<a href="{{ route('admin.daily-levels.index') }}" class="btn btn-secondary">Cancel</a>
</form></div></section>
@endsection

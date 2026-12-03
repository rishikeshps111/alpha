@extends('admin.layouts.app')
@section('content')
<div class="pagetitle"><h1>Day Attempt History</h1></div>
<section class="section dashboard section-top-padding"><div class="main-table-container">
<form class="row g-2 mb-3" method="GET"><div class="col-md-3"><label class="form-label" for="user-id">User ID</label><input class="form-control" id="user-id" type="number" name="user_id" min="1" value="{{ request('user_id') }}"></div><div class="col-md-3"><label class="form-label" for="level">Day</label><input class="form-control" id="level" type="number" name="level" min="1" max="365" value="{{ request('level') }}"></div><div class="col-md-3 align-self-end"><button class="btn btn-primary">Filter</button> <a class="btn btn-secondary" href="{{ route('admin.daily-levels.attempts') }}">Reset</a></div></form>
@if(request()->filled('user_id'))<p>Experience: {{ \App\Models\DailyLevelAttempt::where('user_id', request('user_id'))->count() }} days</p>@endif
<table class="table table-striped"><thead><tr><th>User</th><th>Date (IST)</th><th>Day</th><th>Experience Yes / 7</th><th>Experience Status</th><th>Result</th></tr></thead><tbody>
@forelse($attempts as $attempt)<tr><td><a href="{{ route('admin.daily-levels.attempts', ['user_id' => $attempt->user_id]) }}">{{ $attempt->user?->name ?? 'Deleted user' }} ({{ $attempt->user_id }})</a></td><td>{{ $attempt->attempt_date }}</td><td>{{ $attempt->level_number }}</td><td>{{ $attempt->experience_score ?? 'Legacy' }}</td><td>{{ $attempt->experience_status ?? 'Legacy scoring' }}</td><td>{{ $attempt->passed ? 'Day completed' : 'Retry next day' }}</td></tr>@empty<tr><td colspan="6">No attempts found.</td></tr>@endforelse
</tbody></table>{{ $attempts->links('pagination::bootstrap-5') }}
</div></section>
@endsection

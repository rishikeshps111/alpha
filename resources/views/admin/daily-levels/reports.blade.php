@extends('admin.layouts.app')
@section('content')
<div class="pagetitle"><h1>Quiz Weekly and Overall Reports</h1></div><div class="main-table-container">
<p>Weeks run Wednesday–Tuesday, ending Tuesday at 11:59:59 PM IST. The closed week is available from Wednesday midnight.</p>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form class="row g-3 mb-3"><div class="col-md-4"><label>User ID<input class="form-control" type="number" name="user_id" value="{{ request('user_id') }}" required min="1"></label></div><div class="col-md-4"><label>Week ending Tuesday (optional)<input class="form-control" type="date" name="week_ending" value="{{ request('week_ending') }}"></label></div><div><button class="btn btn-primary">View Report</button></div></form>
@if($report)
<p>Weekly averages include all seven calendar days. Monthly averages cover this month through today (IST). Missed days count as zero. Days counts submitted quizzes.</p>
<table class="table"><thead><tr><th>Period</th><th>Days</th><th>Experience</th></tr></thead><tbody>
@foreach(['weekly','monthly'] as $period)@php($row = $report[$period])<tr><td>{{ $row['period'] }}</td><td>{{ $row['days'] }}</td><td>{{ $row['experience_status'] }}</td></tr>@endforeach
</tbody></table>
@endif
</div>
@endsection

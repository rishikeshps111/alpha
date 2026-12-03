@extends('admin.layouts.app')
@section('title', 'Recruitment App')
@section('content')
<div class="pagetitle"><h1>Recruitment App</h1></div>
<section class="section dashboard section-top-padding">
    <div class="main-table-container">
        @include('admin.recruitment-app.filters')
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>#</th><th>Name</th><th>Mobile</th><th>Registered at (IST)</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($registrations as $registration)
                    <tr>
                        <td>{{ $registrations->firstItem() + $loop->index }}</td>
                        <td>{{ $registration->name }}</td><td>{{ $registration->phone }}</td>
                        <td>{{ \Carbon\CarbonImmutable::parse($registration->registered_at, 'UTC')->timezone('Asia/Kolkata')->format('d M Y h:i A') }}</td>
                        <td><a class="btn btn-primary btn-sm" href="{{ route('admin.recruitment-app.show', $registration->id) }}">Details</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center">No registrations found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $registrations->links('pagination::bootstrap-5') }}
    </div>
</section>
@endsection

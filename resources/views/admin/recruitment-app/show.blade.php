@extends('admin.layouts.app')
@section('title', 'Recruitment Visit Details')
@section('content')
<div class="pagetitle"><h1>{{ $visitor->name }} — Visit Details</h1></div>
<section class="section dashboard section-top-padding">
    <div class="main-table-container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="mb-0">Mobile: <strong>{{ $visitor->phone }}</strong></p>
            <a class="btn btn-outline-primary" href="{{ route('admin.recruitment-app.index') }}">Back to Recruitment App</a>
        </div>
        @include('admin.recruitment-app.filters')
        <p>Passcode access and document/enquiry visits: {{ $visits->total() }}</p>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>#</th><th>Visited at (IST)</th><th>Passcode owner</th><th>Owner mobile</th><th>Activity</th><th>Record</th></tr></thead>
                <tbody>
                @forelse($visits as $visit)
                    @php
                        $actions = ['unlock'=>'Passcode used', 'document_list'=>'Document Box opened', 'document_view'=>'Document viewed', 'document_pdf'=>'PDF downloaded', 'document_front'=>'Document front viewed', 'document_back'=>'Document back viewed', 'enquiry_list'=>'Enquiries opened'];
                    @endphp
                    <tr>
                        <td>{{ $visits->firstItem() + $loop->index }}</td>
                        <td>{{ \Carbon\CarbonImmutable::parse($visit->visited_at, 'UTC')->timezone('Asia/Kolkata')->format('d M Y h:i:s A') }}</td>
                        <td>{{ $visit->owner_name ?? 'Unavailable' }}</td><td>{{ $visit->owner_mobile ?? '—' }}</td>
                        <td>{{ $actions[$visit->action] ?? ucwords(str_replace('_', ' ', $visit->action)) }}</td>
                        <td>{{ $visit->document_name ?? ($visit->resource_id ? '#'.$visit->resource_id : '—') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">No visits found for this registration in the selected dates.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $visits->links('pagination::bootstrap-5') }}
    </div>
</section>
@endsection

@extends('admin.layouts.app')

@section('content')
<div class="pagetitle">
    <h1>Prime Meeting Attendance</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.sessions.prime-meeting') }}">Prime Meeting</a></li>
            <li class="breadcrumb-item active">Attendance</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">
    <div class="main-table-container p-4">
        <form method="GET" class="row align-items-end mb-4">
            <div class="col-md-3">
                <label for="attendance-date" class="form-label fw-bold">Meeting date (IST)</label>
                <input id="attendance-date" type="date" name="date" value="{{ $date }}" class="form-control">
            </div>
            <div class="col-md-auto mt-3 mt-md-0">
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter me-2"></i>Show Attendance</button>
            </div>
        </form>

        @if (! $meeting)
            <div class="alert alert-info mb-0">Create the Prime Meeting settings first. Attendance confirmations will appear here after users click their bubbles.</div>
        @else
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Distributor ID</th>
                            <th>Name</th>
                            <th>Mobile</th>
                            @foreach ($checkpointTimes as $time)
                                <th class="text-center">{{ \Carbon\Carbon::createFromFormat('H:i', $time)->format('h:i A') }}</th>
                            @endforeach
                            <th class="text-center">Attendance</th>
                            <th>Last confirmation (IST)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ $row->distributor_id }}</td>
                                <td>{{ $row->name }}</td>
                                <td>{{ $row->phone }}</td>
                                @foreach ($checkpointTimes as $time)
                                    <td class="text-center">
                                        @if (in_array($time, $row->completed_times, true))
                                            <span class="badge bg-success">Confirmed</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-center"><strong>{{ $row->percentage }}%</strong></td>
                                <td>{{ $row->last_clicked_at ? \Carbon\Carbon::parse($row->last_clicked_at)->timezone('Asia/Kolkata')->format('d M Y h:i A') : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 5 + count($checkpointTimes) }}" class="text-center text-muted py-4">No attendance confirmations for this date.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection

@extends('admin.layouts.app')

@section('content')
<div class="pagetitle">
    <h1>Morning Meeting Link</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Session Management</li>
            <li class="breadcrumb-item active">Morning Meeting Link</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">
    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <div class="table-header mb-3 d-flex justify-content-between align-items-center">
                    <h5>User-Specific Morning Meeting Link</h5>
                    <a href="{{ route('admin.sessions.prime-meetings.create') }}" class="submit-btn btn-sm">
                        <i class="fa-solid fa-plus me-2"></i>Add New Link
                    </a>
                </div>

                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif
                <form action="{{ route('admin.sessions.call-visibility', 'user-prime') }}" method="POST" class="d-flex align-items-center justify-content-between border rounded p-3 mb-3">@csrf @method('PATCH')<div><strong>Show User Prime Meetings in app</strong></div><input type="hidden" name="visible" value="0"><div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="visible" value="1" {{ (\App\Models\GeneralSetting::first()?->user_prime_meetings_visible ?? true) ? 'checked' : '' }} onchange="this.form.submit()"></div></form>

                @if($meetings->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Distributor ID</th>
                                    <th>Meeting Time</th>
                                    <th>Zoom Link</th>
                                    <th>Created At</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($meetings as $meeting)
                                    <tr>
                                        <td>
                                            <strong>{{ $meeting->user->name ?? 'N/A' }}</strong>
                                        </td>
                                        <td>{{ $meeting->user->distributor_id ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge bg-info">{{ $meeting->meeting_time }}</span>
                                        </td>
                                        <td>
                                            <a href="{{ $meeting->zoom_link }}" target="_blank" class="text-decoration-none" title="Open in new tab">
                                                <i class="fa-solid fa-link me-1"></i>View Link
                                            </a>
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ $meeting->created_at->format('M d, Y') }}</small>
                                        </td>
                                        <td>
                                            <form action="{{ route('admin.sessions.prime-meetings.status', $meeting->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="0">
                                                <div class="form-check form-switch mb-0">
                                                    <input class="form-check-input" type="checkbox" name="status" value="1" id="primeMeetingStatus{{ $meeting->id }}" {{ $meeting->status ? 'checked' : '' }} onchange="this.form.submit()">
                                                    <label class="form-check-label small" for="primeMeetingStatus{{ $meeting->id }}">{{ $meeting->status ? 'Enabled' : 'Disabled' }}</label>
                                                </div>
                                            </form>
                                        </td>
                                        <td>
                                            <a href="{{ route('admin.sessions.prime-meetings.edit', $meeting->id) }}" class="btn btn-sm btn-warning" title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                            <form action="{{ route('admin.sessions.prime-meetings.destroy', $meeting->id) }}" method="POST" style="display:inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure?')">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $meetings->links() }}
                    </div>
                @else
                    <div class="alert alert-info">
                        <i class="fa-solid fa-circle-info me-2"></i>No morning meeting links found. 
                        <a href="{{ route('admin.sessions.prime-meetings.create') }}">Create one now</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

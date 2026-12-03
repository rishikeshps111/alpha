@extends('admin.layouts.app')

@section('title', 'Users Files')

@section('content')
<div class="pagetitle">
    <h1>Users Files</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{route('admin.reports.index')}}">View Report</a></li>
            <li class="breadcrumb-item active">Users Files</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">
    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <div class="row">
                    <div class="col-lg-6">
                        <form method="GET" class="w-100">
                            <div class="table-search">
                                <label for="userFileSearch">Search by User Name / Email / Distributor ID</label>
                                <input type="text" id="userFileSearch" class="form-control shadow-none" name="search" value="{{ request('search') }}">
                            </div>
                        </form>
                    </div>
                    <div class="col-lg-6 text-end mt-4 mt-lg-0">
                        <strong>{{ $report->report_title }}</strong>
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-lg-12">
                        <div class="table-container">
                            <div class="row justify-content-between">
                                <div class="col-lg-4">
                                    <div class="entry-select">
                                        <p>Showing</p>
                                        <form method="GET" action="{{route('admin.reports.user-files', $report->id)}}">
                                            <input type="hidden" name="search" value="{{ request('search') }}">
                                            <select name="entries" class="form-select shadow-none" onchange="this.form.submit()">
                                                <option value="10" {{ request('entries') == '10' ? 'selected' : '' }}>10</option>
                                                <option value="20" {{ request('entries') == '20' ? 'selected' : '' }}>20</option>
                                                <option value="50" {{ request('entries') == '50' ? 'selected' : '' }}>50</option>
                                            </select>
                                        </form>
                                        <p>Entries</p>
                                    </div>
                                </div>
                            </div>

                            <div class="table-over">
                                <table class="align-middle mb-0 table tble-cstm table-img-logo nowrap-th">
                                    <thead>
                                        <tr>
                                            <th class="text-center">SL NO</th>
                                            <th class="text-center">User Name</th>
                                            <th class="text-center">Distributor ID</th>
                                            <th class="text-center">Email</th>
                                            <th class="text-center">File Name</th>
                                            <th class="text-center">Uploaded At</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($userFiles as $item)
                                            <tr>
                                                <td>{{ $userFiles->firstItem() + $loop->index }}</td>
                                                <td>{{ $item->user->name ?? '-' }}</td>
                                                <td>{{ $item->user->distributor_id ?? '-' }}</td>
                                                <td>{{ $item->user->email ?? '-' }}</td>
                                                <td>{{ $item->original_name }}</td>
                                                <td>{{ $item->created_at?->format('d M Y h:i A') }}</td>
                                                <td>
                                                    <a href="{{ asset($item->file_path) }}" target="_blank" class="btn btn-sm btn-primary">View File</a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7">No Records Found</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="table_bottom">
                                <p>Showing {{ $userFiles->firstItem() ?? 0 }} to {{ $userFiles->lastItem() ?? 0 }} of {{ $userFiles->total() }} entries</p>
                                <div class="table-pagination">
                                    {{ $userFiles->appends(request()->query())->links() }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
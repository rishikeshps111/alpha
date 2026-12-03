@extends('admin.layouts.app')

@section('title', 'List Supplements Alarm')

@section('content')
<div class="pagetitle">
    <h1>List Supplements Alarm</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
            <li class="breadcrumb-item active">List Supplements Alarm</li>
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
                                <label for="alarmSearch">Search by Session Title</label>
                                <input type="text" id="alarmSearch" class="form-control shadow-none" name="search" value="{{ request('search') }}">
                            </div>
                        </form>
                    </div>
                    <div class="col-lg-4 ms-auto">
                        <div class="top-flex-btns">
                            @if($canCreate)
                                <a href="{{ route('admin.supplements-alarms.create') }}" class="add-btn">Add Supplements Alarm</a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-lg-12">
                        <div class="table-container">
                            <div class="row justify-content-between">
                                <div class="col-lg-4">
                                    <div class="entry-select">
                                        <p>Showing</p>
                                        <form method="GET" action="{{route('admin.supplements-alarms.index')}}">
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
                                            <th class="text-center">Session Title</th>
                                            <th class="text-center">User</th>
                                            <th class="text-center">Added By</th>
                                            <th class="text-center">Description</th>
                                            <th class="text-center">Session Time</th>
                                            <th class="text-center">Status</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($supplementAlarms as $item)
                                            <tr>
                                                <td>{{ $supplementAlarms->firstItem() + $loop->index }}</td>
                                                <td>{{ $item->resolved_session_title }}</td>
                                                <td>
                                                    {{ $item->user?->name ?? '-' }}
                                                    @if($item->user?->distributor_id)
                                                        <div class="small text-muted">{{ $item->user->distributor_id }}</div>
                                                    @endif
                                                </td>
                                                <td>{{ $item->createdByAdmin?->name ?? '-' }}</td>
                                                <td>{{ $item->description ?: '-' }}</td>
                                                <td>{{ \Carbon\Carbon::parse($item->session_time)->format('h:i A') }}</td>
                                                <td>{{ $item->status }}</td>
                                                <td>
                                                    <div class="action-btns">
                                                        @if($canEdit)
                                                            <a href="{{ route('admin.supplements-alarms.edit', $item->id) }}" class="btn-edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                                                        @endif

                                                        @if($canDelete)
                                                            <form action="{{ route('admin.supplements-alarms.destroy', $item->id) }}" method="POST">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn-delete" onclick="return confirm('Delete this supplements alarm?')"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8">No Records Found</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="table_bottom">
                                <p>Showing {{ $supplementAlarms->firstItem() ?? 0 }} to {{ $supplementAlarms->lastItem() ?? 0 }} of {{ $supplementAlarms->total() }} entries</p>
                                <div class="table-pagination">
                                    {{ $supplementAlarms->appends(request()->query())->links() }}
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
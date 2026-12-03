@extends('admin.layouts.app')

@section('title', 'View Report')

@section('content')
<div class="pagetitle">
    <h1>View Report</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
            <li class="breadcrumb-item active">View Report</li>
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
                                <label for="reportSearch">Search by Report Title</label>
                                <input type="text" id="reportSearch" class="form-control shadow-none" name="search" value="{{ request('search') }}">
                            </div>
                        </form>
                    </div>
                    <div class="col-lg-4 ms-auto">
                        <div class="top-flex-btns">
                            <a href="{{ route('admin.reports.create') }}" class="add-btn">Create Report</a>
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
                                        <form method="GET" action="{{route('admin.reports.index')}}">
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
                                            <th class="text-center">Report Title</th>
                                            <th class="text-center">Rows</th>
                                            <th class="text-center">Columns</th>
                                            <th class="text-center">Recipients</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($reports as $item)
                                            <tr>
                                                <td>{{ $reports->firstItem() + $loop->index }}</td>
                                                <td>{{ $item->report_title }}</td>
                                                <td>{{ $item->row_count }}</td>
                                                <td>{{ $item->column_count }}</td>
                                                <td>{{ $item->send_to_all ? 'All Users' : count($item->recipient_user_ids ?? []) . ' selected' }}</td>
                                                <td>
                                                    <div class="action-btns">
                                                        <a href="{{ route('admin.reports.user-files', $item->id) }}" class="btn btn-sm btn-primary">Users Files</a>
                                                        <a href="{{ route('admin.reports.edit', $item->id) }}" class="btn-edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>

                                                        <form action="{{ route('admin.reports.destroy', $item->id) }}" method="POST">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn-delete" onclick="return confirm('Delete this report?')"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6">No Records Found</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="table_bottom">
                                <p>Showing {{ $reports->firstItem() ?? 0 }} to {{ $reports->lastItem() ?? 0 }} of {{ $reports->total() }} entries</p>
                                <div class="table-pagination">
                                    {{ $reports->appends(request()->query())->links() }}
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
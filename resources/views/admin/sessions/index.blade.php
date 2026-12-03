@extends('admin.layouts.app')
@section('content')

    <div class="pagetitle">
        <h1>Manage {{ $pageLabel }}</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
                <li class="breadcrumb-item active">Manage {{ $pageLabel }}</li>
            </ol>
        </nav>
    </div>

    <section class="section dashboard section-top-padding">

        <div class="row">
            <div class="col-lg-12 mb-3">
                <div class="main-table-container">
                    @if($sessionType === 'training')
                        <form action="{{ route('admin.sessions.call-visibility', 'sessions') }}" method="POST" class="d-flex align-items-center justify-content-between border rounded p-3 m-4">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="zoom-meeting-link-visible" class="fw-bold mb-0">Show Zoom Meeting Link in app</label>
                                <div class="small text-muted">Show or hide the Zoom meeting link section for all app users.</div>
                            </div>
                            <input type="hidden" name="visible" value="0">
                            <div class="form-check form-switch mb-0">
                                <input id="zoom-meeting-link-visible" class="form-check-input" type="checkbox" role="switch" name="visible" value="1" {{ $zoomMeetingLinkVisible ? 'checked' : '' }} onchange="this.form.submit()">
                            </div>
                        </form>
                        @error('visible')
                            <div class="alert alert-danger mx-4">{{ $message }}</div>
                        @enderror
                    @endif
                    <div class="row">
                        <div class="col-lg-12 ms-auto ">
                            <div class="top-flex-btns">
                                <a href="{{ route($routePrefix . '.create') }}" class="add-btn">Add {{ $pageLabel }}</a>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="table-container">
                                <div class="row justify-content-between">
                                    <div class="col-lg-4">
                                        <div class="entry-select">
                                            <p>Showing</p>
                                            <form method="GET" action="{{ route($routePrefix . '.index') }}">
                                                <select name="entries" id="entries" class="form-select shadow-none"
                                                    onchange="this.form.submit()">
                                                    <option value="10" {{ request('entries') == '10' ? 'selected' : '' }}>10
                                                    </option>
                                                    <option value="20" {{ request('entries') == '20' ? 'selected' : '' }}>20
                                                    </option>
                                                    <option value="50" {{ request('entries') == '50' ? 'selected' : '' }}>50
                                                    </option>
                                                </select>
                                            </form>
                                            <p>Entries</p>
                                        </div>
                                    </div>

                                    <div class="col-lg-6">
                                        <div class="table-search">
                                            <form method="GET" id="searchForm" class="w-100">
                                                <div class="table-search">
                                                    <label for="search">Search by Session Name</label>
                                                    <input type="text" class="form-control shadow-none" name="search"
                                                        value="{{ request('search') }}" id="searchInput">
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <div class="table-over">
                                    <table class="align-middle mb-0 table  tble-cstm table-img-logo  nowrap-th">
                                        <thead>

                                            <tr>
                                                <th class="text-center">SL NO</th>
                                                <th class="text-center">Session Name</th>
                                                <th class="text-center">Time</th>
                                                @if($showMinAttendance)
                                                    <th class="text-center">Min Attendance</th>
                                                @endif
                                                <th class="text-center">Action</th>

                                            </tr>
                                        </thead>
                                        <tbody id="staffTableBody">
                                            @forelse($sessions as $item)
                                                <tr>
                                                    <td>{{$loop->iteration}}</td>
                                                    <td>{{ $item->session_name }}</td>
                                                    <td>
                                                        {{ \Carbon\Carbon::parse($item->from_time)->format('h:i A') }}
                                                        -
                                                        {{ \Carbon\Carbon::parse($item->to_time)->format('h:i A') }}
                                                    </td>
                                                    @if($showMinAttendance)
                                                        <td>{{ $item->min_attendance_minutes }} mins</td>
                                                    @endif
                                                    <td>
                                                        <div class="action-btns">
                                                            <a href="{{ route($routePrefix . '.urls', $item->id) }}"
                                                                class="btn-edit" title="{{ $showZoomUrls ? 'View Zoom URLs' : 'View Zoom Link' }}"> <i
                                                                    class="fa-solid fa-link" aria-hidden="true"></i></a>
                                                            <a href="{{ route($routePrefix . '.edit', $item->id) }}"
                                                                class="btn-edit"> <i class="fa-solid fa-pen-to-square"
                                                                    aria-hidden="true"></i></a>

                                                            <a href="#!" class="btn-delete"
                                                                onclick="confirmDelete({{ $item->id }})"> <i
                                                                    class="fa-solid fa-trash" aria-hidden="true"></i></a>

                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="15">No Records Found</td>
                                                </tr>
                                            @endforelse

                                        </tbody>
                                    </table>
                                </div>
                                <div class="table_bottom">
                                    <p>Showing {{ $sessions->firstItem() }} to {{ $sessions->lastItem() }} of
                                        {{ $sessions->total() }} entries</p>
                                    <div class="table-pagination">
                                        {{ $sessions->links() }}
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

@section('scripts')

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    deleteSessionAjax(id);
                }
            });
        }

        function deleteSessionAjax(id) {
            const token = document.querySelector('meta[name="csrf-token"]').content;
            
            $.ajax({
                url: "{{ route($routePrefix . '.destroy', 'REPLACE_ID') }}".replace('REPLACE_ID', id),
                type: 'POST',
                data: {
                    '_method': 'DELETE',
                    '_token': token
                },
                success: function(response) {
                    Swal.fire('Deleted!', '{{ $pageLabel }} deleted successfully.', 'success').then(() => {
                        location.reload();
                    });
                },
                error: function(xhr, status, error) {
                    let errorMessage = 'Failed to delete {{ $pageLabel }}';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire('Error!', errorMessage, 'error');
                }
            });
        }
    </script>

    <script>
        $(document).ready(function () {
            function fetchFilteredData() {
                let query = $('#searchInput').val();
                let entries = $('#entriesSelect').val();


                $.ajax({
                    url: "{{ route($routePrefix . '.index') }}",
                    type: "GET",
                    data: {
                        search: query,
                        entries: entries
                    },
                    dataType: "json",
                    success: function (data) {
                        let newContent = $(data.html).find("#staffTableBody").html();
                        $("#staffTableBody").html(newContent);
                    },
                    error: function (xhr, status, error) {
                        console.error("AJAX Error:", status, error);
                    }
                });
            }

            $('#searchInput').on('keyup change', function () {
                fetchFilteredData();
            });

            $('#entriesSelect').on('change', function () {
                fetchFilteredData();
            });
        });
    </script>

@endsection

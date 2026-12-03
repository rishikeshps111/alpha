@extends('admin.layouts.app')
@section('content')

    <div class="pagetitle">
        <h1>Attendance Listing</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
                <li class="breadcrumb-item active">Attendance Listing</li>
            </ol>
        </nav>
    </div>

    <section class="section dashboard section-top-padding">

        @if ($errors->has('attendance_sync'))
            <div class="alert alert-danger">{{ $errors->first('attendance_sync') }}</div>
        @endif

        <div class="row">
            <div class="col-lg-12 mb-3">
                <div class="main-table-container">
                    <div class="row">
                        <div class="col-lg-8">
                            <form method="GET" id="searchForm">
                                <div class="row w-100">
                                    <div class="col-md-4 o-f-inp mb-3">
                                        <label>Filter By Date</label>
                                        <input type="date" name="date_from" id="date_from" class="form-control"
                                            value="{{ request('date_from', now()->format('Y-m-d')) }}">
                                    </div>

                                    <div class="col-lg-4 mb-3">
                                        <div class="o-f-inp">
                                            <label for="">Filter by Role</label>
                                            <select name="role" id="role" class="form-select shadow-none">
                                                <option value="">--- Select ---</option>
                                                @foreach($roles as $role)
                                                    <option value="{{$role->id}}" {{ (string) request('role') === (string) $role->id ? 'selected' : '' }}>{{$role->name}}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-4 mb-3">
                                        <div class="o-f-inp">
                                            <label for="">Filter by Session</label>
                                            <select name="session" id="session" class="form-select shadow-none">
                                                <option value="">--- Select ---</option>
                                                @foreach($sessions as $session)
                                                    <option value="{{$session->id}}" {{ (string) request('session') === (string) $session->id ? 'selected' : '' }}>{{$session->session_name}}</option>
                                                @endforeach

                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="col-lg-3 ms-auto ">
                            <div class="top-flex-btns">
                                <a href="{{route('admin.attendance.create')}}" class="add-btn">Create Attendance</a>
                                <form method="POST" action="{{ route('admin.attendance.sync') }}" id="attendanceSyncForm"
                                    class="d-inline-block ms-2">
                                    @csrf
                                    <input type="hidden" name="session_id" id="sync_session_id"
                                        value="{{ request('session') }}">
                                    <input type="hidden" name="attendance_date" id="sync_attendance_date"
                                        value="{{ request('date_from', now()->format('Y-m-d')) }}">
                                    <button type="submit" class="btn btn-warning btn-sm" id="syncAttendanceButton">Sync From
                                        Zoom</button>
                                </form>
                            </div>
                        </div>


                        <form method="GET" action="{{ route('admin.attendance.export') }}">

                            <!-- Pass Filters -->
                            <input type="hidden" name="role" value="{{ request('role') }}">
                            <input type="hidden" name="session" value="{{ request('session') }}">
                            <input type="hidden" name="date_from" value="{{ request('date_from') }}">
                            <input type="hidden" name="date_to" value="{{ request('date_to') }}">
                            <input type="hidden" name="search" value="{{ request('search') }}">

                            <div class="mb-3">
                                <button name="format" value="xlsx" class="btn btn-success btn-sm">
                                    Export Excel
                                </button>

                                <button name="format" value="csv" class="btn btn-info btn-sm">
                                    Export CSV
                                </button>

                                <button name="format" value="pdf" class="btn btn-danger btn-sm">
                                    Export PDF
                                </button>
                            </div>
                        </form>

                    </div>
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="table-container">
                                <div class="row justify-content-between">
                                    <div class="col-lg-4">
                                        <div class="entry-select">
                                            <p>Showing</p>
                                            <form method="GET" action="{{route('admin.attendance.index')}}">
                                                <select name="entries" id="entriesSelect" class="form-select shadow-none"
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
                                                    <label for="search">Search by Name/Phone No</label>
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
                                                <th class="text-center">User Name</th>
                                                <th class="text-center">Role</th>
                                                <th class="text-center">Date</th>
                                                <th class="text-center">Session</th>
                                                <th class="text-center">Start Time</th>
                                                <th class="text-center">End Time</th>
                                                <th class="text-center">Attended Time</th>
                                                <th class="text-center">Status</th>
                                                <th class="text-center">Activity Log</th>
                                                <th class="text-center">Remarks</th>

                                            </tr>
                                        </thead>
                                        <tbody id="staffTableBody">
                                            @forelse($attendance as $item)
                                                <tr>
                                                    <td>{{$loop->iteration}}</td>
                                                    <td class="text-center">{{ $item->user->name ?? '-' }}</td>
                                                    <td class="text-center">{{ $item->roles->name }}</td>
                                                    <td class="text-center">
                                                        {{ \Carbon\Carbon::parse($item->date)->format('d/m/Y') }}</td>
                                                    <td class="text-center"> {{$item->sessions->session_name}}(
                                                        {{ \Carbon\Carbon::parse($item->sessions->from_time)->format('h:i A') }}
                                                        -
                                                        {{ \Carbon\Carbon::parse($item->sessions->to_time)->format('h:i A') }} )
                                                    </td>
                                                    <td class="text-center">
                                                        {{ $item->start_time ? \Carbon\Carbon::parse($item->start_time)->format('h:i A') : '-' }}
                                                    </td>
                                                    <td class="text-center">
                                                        {{ $item->end_time ? \Carbon\Carbon::parse($item->end_time)->format('h:i A') : '-' }}
                                                    </td>
                                                    <td class="text-center">{{ $item->attended_minutes }} mins</td>
                                                    <td class="text-center"> @php
                                                        $displayStatus = $item->computed_status ?? $item->status;
                                                        $statusColor = match ($displayStatus) {
                                                            'Full' => 'green',
                                                            'Half' => 'yellow',
                                                            'Absent' => 'red',
                                                            'Joined' => 'blue',
                                                            default => 'gray'
                                                        };
                                                    @endphp
                                                        <span style="
                                                            display:inline-block;
                                                            width:15px;
                                                            height:15px;
                                                            border-radius:50%;
                                                            background-color:{{ $statusColor }};
                                                        " title="{{ $displayStatus }}">
                                                        </span> {{ $displayStatus }}
                                                    </td>
                                                    <td>
                                                        @if($item->attendanceLogs->isEmpty())
                                                            <span class="text-muted">No activity synced</span>
                                                        @else
                                                            <div class="attendance-activity-stack">
                                                                @foreach($item->attendanceLogs as $log)
                                                                    <div class="attendance-activity-row">
                                                                        <span
                                                                            class="attendance-activity-badge attendance-activity-{{ $log->event_type }}">
                                                                            {{ $log->event_type === 'join' ? 'Check-in' : 'Check-out' }}
                                                                        </span>
                                                                        <span
                                                                            class="attendance-activity-time">{{ optional($log->occurred_at)?->copy()?->timezone(config('services.zoom.timezone', 'Asia/Kolkata'))?->format('h:i A') ?? '-' }}</span>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td class="text-center">{{ $item->remarks ?? '-' }}</td>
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
                                    <p>Showing {{ $attendance->firstItem() }} to {{ $attendance->lastItem() }} of
                                        {{ $attendance->total() }} entries</p>
                                    <div class="table-pagination">
                                        {{ $attendance->links() }}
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

    <style>
        .attendance-activity-stack {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 190px;
        }

        .attendance-activity-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 6px 10px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            background: #f8fafc;
        }

        .attendance-activity-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .attendance-activity-join {
            background: #dcfce7;
            color: #166534;
        }

        .attendance-activity-leave {
            background: #fee2e2;
            color: #991b1b;
        }

        .attendance-activity-time {
            font-weight: 600;
            color: #0f172a;
            white-space: nowrap;
        }
    </style>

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
                    let form = document.getElementById('delete-sessions-' + id);
                    if (form) {
                        form.submit();
                    } else {
                        Swal.fire('Error', 'Delete form not found!', 'error');
                    }
                }
            });
        }
    </script>

    <script>
        $(document).ready(function () {
            function syncManualFormState() {
                $('#sync_session_id').val($('#session').val());
                $('#sync_attendance_date').val($('#date_from').val());

                const canSync = Boolean($('#session').val()) && Boolean($('#date_from').val());
                $('#syncAttendanceButton').prop('disabled', !canSync);
            }

            function fetchFilteredData() {
                let query = $('#searchInput').val();
                let date_from = $('#date_from').val();
                let date_to = $('#date_to').val();
                let role = $('#role').val();
                let session = $('#session').val();
                let entries = $('#entriesSelect').val();


                $.ajax({
                    url: "{{ route('admin.attendance.index') }}",
                    type: "GET",
                    data: {
                        search: query,
                        date_from: date_from,
                        date_to: date_to,
                        role: role,
                        session: session,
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

                syncManualFormState();
            }

            $('#searchInput,#date_from,#date_to,#role,#session').on('keyup change', function () {
                fetchFilteredData();
            });

            $('#entriesSelect').on('change', function () {
                fetchFilteredData();
            });

            $('#attendanceSyncForm').on('submit', function (event) {
                syncManualFormState();

                if (!$('#sync_session_id').val() || !$('#sync_attendance_date').val()) {
                    event.preventDefault();
                    Swal.fire('Missing filters', 'Please select a session and date before syncing attendance.', 'warning');
                    return;
                }

                event.preventDefault();

                Swal.fire({
                    title: 'Sync attendance from Zoom?',
                    text: 'Existing attendance rows and activity logs for the selected session and date will be cleared and rebuilt from Zoom report data.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, sync now',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (!result.isConfirmed) {
                        return;
                    }

                    $('#syncAttendanceButton').prop('disabled', true);
                    event.currentTarget.submit();
                });
            });

            syncManualFormState();
            fetchFilteredData();
        });
    </script>

@endsection
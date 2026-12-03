@extends('admin.layouts.app')

@section('content')
<div class="pagetitle">
    <h1>Special meeting link</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item">Session Management</li>
            <li class="breadcrumb-item active">Special meeting link</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">
    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container p-4">
                <form action="{{ route('admin.sessions.call-visibility', 'morning') }}" method="POST" class="d-flex align-items-center justify-content-between border rounded p-3 mb-4">@csrf @method('PATCH')<div><strong>Show Special Meeting Links in app</strong></div><input type="hidden" name="visible" value="0"><div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="visible" value="1" {{ (\App\Models\GeneralSetting::first()?->morning_meetings_visible ?? true) ? 'checked' : '' }} onchange="this.form.submit()"></div></form>
                <div class="row mb-4 align-items-end">
                    <div class="col-md-4">
                        <label for="dateRange" class="form-label fw-bold small text-secondary">Filter by Date Range:</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-calendar text-muted"></i></span>
                            <input type="text" id="dateRange" class="form-control border-start-0 shadow-none bg-white" placeholder="Select Date Range" readonly>
                            <button class="btn btn-outline-secondary" type="button" id="clearDateRangeBtn" title="Clear Filter">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="linkTypeFilter" class="form-label fw-bold small text-secondary">Filter by Link Type:</label>
                        <select id="linkTypeFilter" class="form-select shadow-none">
                            <option value="">--All Links--</option>
                            <option value="general">General Links</option>
                            <option value="user">User-Specific Links</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="morningMeetingsTable" class="table table-striped align-middle mb-0 w-100 table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 8%;">ID</th>
                                <th style="width: 12%;">Type</th>
                                <th style="width: 15%;">User</th>
                                <th style="width: 25%;">Meeting Link</th>
                                <th style="width: 12%;">Created By</th>
                                <th style="width: 15%;">Date</th>
                                <th style="width: 13%;">Meeting Time</th>
                                <th style="width: 13%;">Status</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
    <!-- DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <!-- jQuery and DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Moment.js + DateRangePicker -->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

    <script>
        $(document).ready(function() {
            let table = $('#morningMeetingsTable').DataTable({
                processing: true,
                serverSide: true,
                order: [[0, 'desc']], // Default sorting by ID descending
                ajax: {
                    url: "{{ route('admin.sessions.morning-meeting-links.data') }}",
                    data: function (d) {
                        const val = $('#dateRange').val();
                        if (val && $('#dateRange').data('daterangepicker')) {
                            const picker = $('#dateRange').data('daterangepicker');
                            d.start_date = picker.startDate.format('YYYY-MM-DD');
                            d.end_date = picker.endDate.format('YYYY-MM-DD');
                        }
                        d.link_type = $('#linkTypeFilter').val();
                    }
                },
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'link_type', name: 'link_type' },
                    { data: 'user_name', name: 'user.name' },
                    { data: 'meeting_link', name: 'meeting_link' },
                    { data: 'created_by_name', name: 'creator.name' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'meeting_time', name: 'meeting_time' },
                    { data: 'status', name: 'status', orderable: false, searchable: false }
                ],
                language: {
                    processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>'
                }
            });

            $('#dateRange').daterangepicker({
                autoUpdateInput: false,
                locale: {
                    cancelLabel: 'Clear',
                    format: 'YYYY-MM-DD'
                }
            });

            $('#dateRange').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('YYYY-MM-DD') + ' to ' + picker.endDate.format('YYYY-MM-DD'));
                table.draw();
            });

            $('#dateRange').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
                table.draw();
            });

            $('#clearDateRangeBtn').on('click', function() {
                $('#dateRange').val('');
                table.draw();
            });

            $('#linkTypeFilter').on('change', function() {
                table.draw();
            });
        });
    </script>
@endsection

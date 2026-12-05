@extends('admin.layouts.app')
@section('title', 'Manage Lucky Draw')
@section('content')
    <div class="pagetitle">
        <h1>Manage Lucky Draw</h1>
    </div>
    <section class="section dashboard section-top-padding">
        <div class="main-table-container">
            <div class="row align-items-end mb-3 o-f-inp">
                <div class="col-md-3"><label for="gameFilter">Filter by Game</label><select id="gameFilter"
                        class="form-select shadow-none">
                        <option value="">All games</option>@foreach($games as $game)
                        <option value="{{ $game->id }}">{{ $game->name }}</option>@endforeach
                    </select></div>
                <div class="col-md-2"><label for="dateFrom">Date From</label><input id="dateFrom" type="date"
                        class="form-control"></div>
                <div class="col-md-2"><label for="dateTo">Date To</label><input id="dateTo" type="date"
                        class="form-control"></div>
                <div class="col-md-2"><button id="clearFilters" class="btn btn-outline-secondary" type="button">Clear
                        filters</button></div>
                <div class="col-md-3 text-md-end mt-3 mt-md-0"><button type="button" class="add-btn" id="addSchedule"><i
                            class="fa-solid fa-plus me-1"></i>Add Lucky Draw</button></div>
            </div>
            <div class="table-container">
                <div class="table-over">
                    <table id="schedulesTable" class="align-middle mb-0 table tble-cstm nowrap-th w-100">
                        <thead>
                            <tr>
                                <th class="text-center">SL NO</th>
                                <th>Game Name</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Winner</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </section>
    <div class="modal fade" id="scheduleModal" tabindex="-1" aria-labelledby="scheduleModalTitle" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="scheduleForm">
                    <div class="modal-header">
                        <h5 class="modal-title text-dark" id="scheduleModalTitle">Add Lucky Draw</h5><button type="button"
                            class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body o-f-inp"><input type="hidden" id="scheduleId">
                        <div class="mb-3"><label for="scheduleGame">Lucky Draw Game Name <span
                                    class="text-danger">*</span></label><select id="scheduleGame" class="form-select"
                                required>
                                <option value="">Select Game</option>@foreach($games as $game)
                                    <option value="{{ $game->id }}" data-enabled="{{ $game->is_enabled ? 1 : 0 }}">
                                {{ $game->name }}</option>@endforeach
                            </select></div>
                        <div class="mb-3"><label for="scheduleDate">Lucky Draw Date <span
                                    class="text-danger">*</span></label><input id="scheduleDate" type="date"
                                class="form-control" required></div>
                        <div class="mb-3"><label for="scheduleTime">Lucky Draw Time <span
                                    class="text-danger">*</span></label><input id="scheduleTime" type="time"
                                class="form-control" required></div>
                        <div class="mb-3"><label for="scheduleSpeed">Wheel Speed (degrees per second) <span
                                    class="text-danger">*</span></label><input id="scheduleSpeed" type="number" min="1"
                                max="360" step="0.01" value="73" class="form-control" required><small
                                class="text-muted">Default: 73°/second. Higher values spin faster.</small></div>
                        <div id="scheduleErrors" class="text-danger small"></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">Cancel</button><button type="submit" class="submit-btn"
                            id="saveSchedule">Save</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="viewScheduleModal" tabindex="-1" aria-labelledby="viewScheduleTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="viewScheduleTitle" class="modal-title text-dark">Lucky Draw Details</h5><button type="button"
                        class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-striped align-middle">
                        <tbody>
                            <tr>
                                <th>Game Name</th>
                                <td id="viewGame"></td>
                            </tr>
                            <tr>
                                <th>Lucky Draw Date</th>
                                <td id="viewDate"></td>
                            </tr>
                            <tr>
                                <th>Lucky Draw Time</th>
                                <td id="viewTime"></td>
                            </tr>
                            <tr>
                                <th>Wheel Speed</th>
                                <td id="viewSpeed"></td>
                            </tr>
                            <tr>
                                <th>Winner</th>
                                <td id="viewWinner"></td>
                            </tr>
                        </tbody>
                    </table>
                    <h6 class="mt-4">Participants</h6>
                    <div class="table-container">
                        <div class="table-over">
                            <table class="table tble-cstm align-middle mb-0 w-100">
                                <thead>
                                    <tr>
                                        <th>SL NO</th>
                                        <th>User Name</th>
                                        <th>Uploaded File</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="viewParticipants"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><a id="viewParticipantsLink" class="btn btn-primary"
                        href="#">Participants</a><button class="btn btn-secondary" type="button"
                        data-bs-dismiss="modal">Close</button></div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(function () {
            $('#gameFilter').select2({ width: '100%' });
            $('#scheduleGame').select2({ width: '100%', dropdownParent: $('#scheduleModal') });
            const base = @json(url('admin/lucky-draw')), csrf = @json(csrf_token());
            const modal = new bootstrap.Modal(document.getElementById('scheduleModal')), viewModal = new bootstrap.Modal(document.getElementById('viewScheduleModal'));
            const table = $('#schedulesTable').DataTable({
                processing: true, serverSide: true, ajax: { url: base, data: d => { d.game_id = $('#gameFilter').val(); d.date_from = $('#dateFrom').val(); d.date_to = $('#dateTo').val(); } }, order: [[2, 'desc']], columnDefs: [{ targets: [0, 5], className: 'text-center' }], columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false }, { data: 'game_name', name: 'game.name', orderable: false }, { data: 'draw_date', name: 'draw_date' }, { data: 'draw_time', name: 'draw_time' }, { data: 'winner', orderable: false, searchable: false }, { data: 'action', orderable: false, searchable: false }
                ]
            });
            function reset() { $('#scheduleForm')[0].reset(); $('#scheduleId').val(''); $('#scheduleSpeed').val('73'); $('#scheduleErrors').empty(); $('#scheduleGame option').each(function () { this.disabled = $(this).data('enabled') === 0; }); $('#scheduleGame').val('').trigger('change'); }
            function error(xhr) { const errors = xhr.responseJSON?.errors || {}; $('#scheduleErrors').text(Object.values(errors).flat().join(' ') || xhr.responseJSON?.message || 'Unable to save Lucky Draw.'); }
            $('#gameFilter,#dateFrom,#dateTo').on('change', () => table.ajax.reload());
            $('#clearFilters').on('click', () => { $('#gameFilter').val('').trigger('change'); $('#dateFrom,#dateTo').val(''); table.ajax.reload(); });
            $('#addSchedule').on('click', () => { reset(); $('#scheduleModalTitle').text('Add Lucky Draw'); modal.show(); });
            $('#schedulesTable').on('click', '.lucky-schedule-view', function () { $.get(base + '/' + $(this).data('id')).done(r => { const d = r.data; $('#viewGame').text(d.game_name); $('#viewDate').text(d.draw_date.split('-').reverse().join('-')); $('#viewTime').text(new Date('2000-01-01T' + d.draw_time).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' })); $('#viewSpeed').text(d.spin_speed_degrees_per_second + '°/second'); $('#viewWinner').empty().append($('<span>').addClass('badge ' + (d.status === 'pending' ? 'bg-warning text-dark' : d.winner ? 'bg-success' : 'bg-secondary')).text(d.status === 'pending' ? 'Pending' : d.winner || 'No winner')); const body = $('#viewParticipants').empty(); if (!d.participants.length) body.append($('<tr>').append($('<td colspan="4" class="text-center">').text('No participants have been submitted for this Lucky Draw.'))); d.participants.forEach((p, i) => body.append($('<tr>').append($('<td>').text(i + 1), $('<td>').text(p.name), $('<td>').append($('<div>').addClass('d-flex flex-wrap gap-2').append($('<a target="_blank" rel="noopener">').addClass('btn btn-primary btn-sm').attr('href', p.file_url).append($('<i>').addClass('fa-solid fa-eye me-1'), 'View'), $('<a>').addClass('btn btn-success btn-sm').attr('href', p.file_download_url).append($('<i>').addClass('fa-solid fa-download me-1'), 'Download'))), $('<td>').append($('<span>').addClass('badge ' + (p.status === 'approved' ? 'bg-success' : p.status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark')).text(p.status))))); $('#viewParticipantsLink').attr('href', d.participants_url); viewModal.show(); }).fail(() => Swal.fire('Error', 'Unable to load Lucky Draw.', 'error')); });
            $('#schedulesTable').on('click', '.lucky-schedule-edit', function () { reset(); $.get(base + '/' + $(this).data('id')).done(r => { const d = r.data; $('#scheduleId').val(d.id); $('#scheduleGame option[value="' + d.game_id + '"]').prop('disabled', false); $('#scheduleGame').val(String(d.game_id)).trigger('change'); $('#scheduleDate').val(d.draw_date); $('#scheduleTime').val(d.draw_time); $('#scheduleSpeed').val(d.spin_speed_degrees_per_second); $('#scheduleModalTitle').text('Edit Lucky Draw'); modal.show(); }).fail(() => Swal.fire('Error', 'Unable to load Lucky Draw.', 'error')); });
            $('#scheduleForm').on('submit', function (e) { e.preventDefault(); const id = $('#scheduleId').val(); $('#saveSchedule').prop('disabled', true); $.ajax({ url: id ? base + '/' + id : base, method: 'POST', data: { _token: csrf, ...(id ? { _method: 'PUT' } : {}), game_id: $('#scheduleGame').val(), draw_date: $('#scheduleDate').val(), draw_time: $('#scheduleTime').val(), spin_speed_degrees_per_second: $('#scheduleSpeed').val() } }).done(r => { modal.hide(); table.ajax.reload(null, false); Swal.fire('Success', r.message, 'success'); }).fail(error).always(() => $('#saveSchedule').prop('disabled', false)); });
            $('#schedulesTable').on('click', '.lucky-schedule-delete', function () { const id = $(this).data('id'); Swal.fire({ title: 'Delete Lucky Draw?', text: 'This also deletes its participants and winner result. This action cannot be undone.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#dc3545' }).then(r => { if (!r.isConfirmed) return; $.ajax({ url: base + '/' + id, method: 'POST', data: { _token: csrf, _method: 'DELETE' } }).done(r => { table.ajax.reload(null, false); Swal.fire('Deleted', r.message, 'success'); }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Unable to delete Lucky Draw.', 'error')); }); });
        });
    </script>
@endsection

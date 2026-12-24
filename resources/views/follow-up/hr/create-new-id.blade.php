@extends('follow-up.hr.layout')
@section('title', 'Create New ID')
@push('head')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
<style>
    #assignmentForm .o-f-inp label { display: block; margin-bottom: 5px; font-size: 16px; font-weight: 500; }
    #assignmentForm .o-f-inp input { height: 56px; padding: 12px 15px; border-radius: 8px; font-size: 16px; }
    #assignmentForm .select2-container--default .select2-selection--single { height: 56px !important; border-radius: 8px; font-size: 16px !important; }
    #assignmentForm .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 54px !important; padding-left: 15px; }
    #assignmentForm .select2-container--default .select2-selection--single .select2-selection__arrow { height: 54px !important; }
</style>
@endpush
@section('content')
<div class="col-lg-12 mb-3"><div class="main-table-container">
    <form id="assignmentForm" method="POST" action="{{ route('follow-up.hr.create-new-id.store') }}" class="row">
        @csrf
        <div id="methodField"></div>
        <div class="col-lg-4 mb-3 o-f-inp"><label for="userId">Enter Name</label><select id="userId" name="user_id" class="form-select shadow-none" required><option value="">Search name</option></select></div>
        <div class="col-lg-4 mb-3 o-f-inp"><label for="userPhone">Enter Mobile Number</label><input id="userPhone" type="text" class="form-control shadow-none" placeholder="Enter Mobile Number" disabled></div>
        <div class="col-lg-4 mb-3 o-f-inp"><label for="userDistributor">Enter Distributor ID</label><input id="userDistributor" type="text" class="form-control shadow-none" placeholder="Enter Distributor ID" disabled></div>
        <div class="col-lg-4 mb-3 o-f-inp"><label for="userPasscode">Program Passcode</label><input id="userPasscode" name="passcode" type="text" class="form-control shadow-none" placeholder="Enter Program Passcode" value="{{ old('passcode') }}" maxlength="255" required></div>
        <div class="col-lg-12 text-end"><button id="cancelEdit" type="button" class="btn btn-outline-secondary d-none">Cancel</button> <button type="submit" class="add-btn"><span id="submitLabel">Submit</span></button></div>
    </form>
</div></div>
<div class="col-lg-12 mb-3"><div class="main-table-container"><div class="table-container"><div class="table-over">
    <table id="createNewIdsTable" class="align-middle mb-0 table tble-cstm table-img-logo nowrap-th w-100"><thead><tr>
        <th class="text-center">SL No</th><th class="text-center">Name</th><th class="text-center">Mobile Number</th><th class="text-center">Distributor ID</th><th class="text-center">Passcode</th><th class="text-center">Status</th><th class="text-center">Action</th>
    </tr></thead><tbody>
    @foreach($assignments as $assignment)
        <tr><td class="text-center">{{ $loop->iteration }}</td><td class="text-center">{{ $assignment->user?->name ?? 'Deleted user' }}</td><td class="text-center">{{ $assignment->user?->phone }}</td><td class="text-center">{{ $assignment->user?->distributor_id }}</td><td class="text-center">{{ $assignment->passcode ?: 'Not set' }}</td><td class="text-center"><div class="form-check form-switch d-inline-flex align-items-center gap-2"><input class="form-check-input assignment-status" type="checkbox" role="switch" data-url="{{ route('follow-up.hr.create-new-id.status', $assignment) }}" aria-label="Program access for {{ $assignment->user?->name ?? 'user' }}" @checked($assignment->is_active)><span class="assignment-status-label">{{ $assignment->is_active ? 'Active' : 'Inactive' }}</span></div></td><td class="text-center"><div class="action-btns d-flex justify-content-center gap-2">
            <button type="button" class="btn-edit edit-assignment" data-url="{{ route('follow-up.hr.create-new-id.show', $assignment) }}" aria-label="Edit"><i class="fa-solid fa-pen-to-square"></i></button>
            <form method="POST" action="{{ route('follow-up.hr.create-new-id.destroy', $assignment) }}" class="delete-assignment">@csrf @method('DELETE')<button type="submit" class="btn-delete" aria-label="Delete"><i class="fa-solid fa-trash"></i></button></form>
        </div></td></tr>
    @endforeach
    </tbody></table>
</div></div></div></div>
@endsection
@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function () {
    const success = @json(session('success'));
    const error = @json($errors->first());
    if (success) Swal.fire({title: 'Success', text: success, icon: 'success'});
    if (error) Swal.fire({title: 'Error', text: error, icon: 'error'});
    $('#createNewIdsTable').DataTable({
        pageLength: 10,
        order: [[1, 'asc']],
        columnDefs: [{targets: [0, 5, 6], orderable: false, searchable: false}],
        language: {emptyTable: 'No IDs added yet.'},
        drawCallback: function () {
            const api = this.api();
            api.column(0, {page: 'current'}).nodes().each((cell, index) => {
                cell.textContent = api.page.info().start + index + 1;
            });
        }
    });
    const base = @json(route('follow-up.hr.create-new-id.index'));
    const user = $('#userId');
    user.select2({width: '100%', placeholder: 'Search LM, TM, or DM users in your downline', allowClear: true, ajax: {
        url: @json(route('follow-up.hr.create-new-id.users')), dataType: 'json', delay: 250,
        data: params => ({q: params.term || ''}), processResults: data => data
    }});
    user.on('select2:select', event => {
        $('#userPhone').val(event.params.data.phone || '');
        $('#userDistributor').val(event.params.data.distributor_id || '');
    });
    user.on('select2:clear', () => $('#userPhone,#userDistributor').val(''));
    function reset() {
        $('#assignmentForm').attr('action', base);
        $('#methodField').empty();
        user.val(null).trigger('change');
        $('#userPhone,#userDistributor').val('');
        $('#userPasscode').val('');
        $('#submitLabel').text('Submit');
        $('#cancelEdit').addClass('d-none');
    }
    $('#cancelEdit').on('click', reset);
    $('#createNewIdsTable').on('click', '.edit-assignment', function () {
        $.get($(this).data('url')).done(response => {
            const item = response.data;
            reset();
            $('#assignmentForm').attr('action', base + '/' + item.id);
            $('#methodField').html('<input type="hidden" name="_method" value="PUT">');
            user.append(new Option(item.name + ' (' + item.distributor_id + ')', item.user_id, true, true)).trigger('change');
            $('#userPhone').val(item.phone || '');
            $('#userDistributor').val(item.distributor_id || '');
            $('#userPasscode').val(item.passcode || '');
            $('#submitLabel').text('Update');
            $('#cancelEdit').removeClass('d-none');
            window.scrollTo({top: 0, behavior: 'smooth'});
        }).fail(() => Swal.fire({title: 'Error', text: 'Unable to load this ID.', icon: 'error'}));
    });
    $('#createNewIdsTable').on('submit', '.delete-assignment', function (event) {
        event.preventDefault();
        const form = this;
        Swal.fire({title: 'Remove this ID?', icon: 'warning', showCancelButton: true,
            confirmButtonText: 'Remove', confirmButtonColor: '#dc3545'}).then(result => {
            if (result.isConfirmed) form.submit();
        });
    });
    $('#createNewIdsTable').on('change', '.assignment-status', function () {
        const toggle = this;
        const active = toggle.checked;
        toggle.disabled = true;
        $.ajax({url: toggle.dataset.url, method: 'POST', data: {_token: @json(csrf_token()), _method: 'PATCH', is_active: active ? 1 : 0}})
            .done(response => $(toggle).siblings('.assignment-status-label').text(response.is_active ? 'Active' : 'Inactive'))
            .fail(() => { toggle.checked = !active; Swal.fire('Error', 'Unable to update status.', 'error'); })
            .always(() => { toggle.disabled = false; });
    });
});
</script>
@endpush

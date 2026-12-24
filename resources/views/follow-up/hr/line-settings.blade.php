@extends('follow-up.hr.layout')
@section('title', 'Line Settings')
@push('head')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
@endpush
@section('content')
<div class="col-lg-12 mb-3"><div class="main-table-container">
    <form id="lineForm" method="POST" action="{{ route('follow-up.hr.lines.store') }}" class="row">
        @csrf
        <div id="lineMethod"></div>
        <div class="col-lg-6 mb-3 o-f-inp"><label for="lineName">Create New Line</label><input id="lineName" type="text" name="name" class="form-control shadow-none" placeholder="Create New Line" maxlength="255" value="{{ old('name') }}" required></div>
        <div class="col-lg-6 mb-3 o-f-inp"><label for="lineStatus">Status</label><select id="lineStatus" name="status" class="form-select shadow-none"><option value="Active" @selected(old('status', 'Active') === 'Active')>Active</option><option value="Inactive" @selected(old('status') === 'Inactive')>Inactive</option></select></div>
        <div class="col-lg-12 text-end"><button id="cancelLineEdit" type="button" class="btn btn-outline-secondary d-none">Cancel</button> <button type="submit" class="add-btn"><span id="lineSubmitLabel">Submit</span></button></div>
    </form>
</div></div>
<div class="col-lg-12 mb-3"><div class="main-table-container"><div class="table-container"><div class="table-over">
    <table id="lineSettingsTable" class="align-middle mb-0 table tble-cstm table-img-logo nowrap-th w-100"><thead><tr><th class="text-center">SL No</th><th class="text-center">Line</th><th class="text-center">Status</th><th class="text-center">Action</th></tr></thead><tbody>
    @foreach($lines as $line)
        <tr><td class="text-center">{{ $loop->iteration }}</td><td class="text-center">{{ $line->name }}</td><td class="text-center">{{ $line->status }}</td><td class="text-center"><div class="action-btns d-flex justify-content-center gap-2">
            <button type="button" class="btn-edit edit-line" data-id="{{ $line->id }}" data-name="{{ $line->name }}" data-status="{{ $line->status }}" aria-label="Edit"><i class="fa-solid fa-pen-to-square"></i></button>
            <form method="POST" action="{{ route('follow-up.hr.lines.destroy', $line) }}" class="delete-line">@csrf @method('DELETE')<button type="submit" class="btn-delete" aria-label="Delete"><i class="fa-solid fa-trash"></i></button></form>
        </div></td></tr>
    @endforeach
    </tbody></table>
</div></div></div></div>
@endsection
@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const success = @json(session('success'));
    const error = @json($errors->first());
    if (success) Swal.fire({title: 'Success', text: success, icon: 'success'});
    if (error) Swal.fire({title: 'Error', text: error, icon: 'error'});
    $('#lineSettingsTable').DataTable({
        pageLength: 10,
        order: [[1, 'asc']],
        columnDefs: [{targets: [0, 3], orderable: false, searchable: false}],
        language: {emptyTable: 'No lines added yet.'},
        drawCallback: function () {
            const api = this.api();
            api.column(0, {page: 'current'}).nodes().each((cell, index) => {
                cell.textContent = api.page.info().start + index + 1;
            });
        }
    });
    const lineBase = @json(route('follow-up.hr.lines.index'));
    const lineForm = document.getElementById('lineForm');
    function resetLineForm() {
        lineForm.action = lineBase;
        document.getElementById('lineMethod').replaceChildren();
        document.getElementById('lineName').value = '';
        document.getElementById('lineStatus').value = 'Active';
        document.getElementById('lineSubmitLabel').textContent = 'Submit';
        document.getElementById('cancelLineEdit').classList.add('d-none');
    }
    document.getElementById('cancelLineEdit').addEventListener('click', resetLineForm);
    $('#lineSettingsTable').on('click', '.edit-line', function () {
        const button = this;
        lineForm.action = lineBase + '/' + button.dataset.id;
        const method = document.createElement('input');
        method.type = 'hidden'; method.name = '_method'; method.value = 'PUT';
        document.getElementById('lineMethod').replaceChildren(method);
        document.getElementById('lineName').value = button.dataset.name;
        document.getElementById('lineStatus').value = button.dataset.status;
        document.getElementById('lineSubmitLabel').textContent = 'Update';
        document.getElementById('cancelLineEdit').classList.remove('d-none');
        window.scrollTo({top: 0, behavior: 'smooth'});
    });
    $('#lineSettingsTable').on('submit', '.delete-line', function (event) {
        event.preventDefault();
        const form = this;
        Swal.fire({title: 'Delete this line?', icon: 'warning', showCancelButton: true,
            confirmButtonText: 'Delete', confirmButtonColor: '#dc3545'}).then(result => {
            if (result.isConfirmed) form.submit();
        });
    });
</script>
@endpush

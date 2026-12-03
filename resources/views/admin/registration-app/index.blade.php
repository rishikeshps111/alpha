@extends('admin.layouts.app')

@section('content')
<div class="pagetitle"><h1>Registration App</h1></div>
<section class="section dashboard section-top-padding">
    @include('admin.registration-app.video')
    <div class="main-table-container">
        <div class="d-flex justify-content-end mb-3 gap-2">
            <a href="{{ route('admin.registration-app.export') }}" class="export-btn">Export CSV</a>
            <a href="{{ route('admin.registration-app.create') }}" class="add-btn">Add Registration</a>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label for="registration-user-group-filter" class="form-label">User Group</label>
                <select id="registration-user-group-filter" class="form-select">
                    <option value="">All User Groups</option>
                    @foreach ($userGroups as $userGroup)
                        <option value="{{ $userGroup->id }}">{{ $userGroup->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="registration-date-range" class="form-label">Registered Date</label>
                <input id="registration-date-range" class="form-control" readonly>
            </div>
        </div>
        <table id="registrationTable" class="table table-striped align-middle w-100">
            <thead><tr><th><input type="checkbox" id="registration-select-all" title="Select all rows on this page"></th><th>#</th><th>Name</th><th>Mobile</th><th>State</th><th>District</th><th>Language</th><th>User Group</th><th>WFA Staff</th><th>Passcode Used (IST)</th><th>Registered At</th><th>Action</th></tr></thead>
        </table>
    </div>
</section>
@endsection

@section('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script>
$(function () {
    $('#registration-date-range').daterangepicker({ startDate: moment().startOf('year'), endDate: moment().endOf('year'), locale:{format:'YYYY-MM-DD'} });
    $('#registrationTable').DataTable({
        processing: true,
        serverSide: true,
        order: [[10, 'desc']],
        ajax: {
            url: '{{ route('admin.registration-app.data') }}',
            data: function (data) {
                data.user_group_id = $('#registration-user-group-filter').val();
                var picker = $('#registration-date-range').data('daterangepicker');
                if (picker) { data.start_date = picker.startDate.format('YYYY-MM-DD'); data.end_date = picker.endDate.format('YYYY-MM-DD'); }
            }
        },
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        dom: 'Bfrtip',
        buttons: [
            { text: 'CSV (Selected)', action: function () { exportSelected('csv'); } },
            { text: 'Excel (Selected)', action: function () { exportSelected('xlsx'); } },
            { text: 'Print Selected to PDF', className: 'print-selected', enabled: false, action: function () { exportSelected('pdf'); } }
        ],
        columns: [
            { data: 'select_row', name: 'select_row', orderable: false, searchable: false },
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'mobile', name: 'mobile' },
            { data: 'state_name', name: 'state.name' },
            { data: 'district_name', name: 'district.name' },
            { data: 'language_name', name: 'language.name' },
            { data: 'user_group_name', name: 'userGroup.name' },
            { data: 'wfa_staff', orderable: false, searchable: false },
            { data: 'passcode_used_at', orderable: false, searchable: false },
            { data: 'created_at', name: 'created_at' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        createdRow: function (row, data) {
            if (data.whatsapp_shared_at) {
                $(row).addClass('table-success');
            }
        }
    });

    $('#registration-user-group-filter').on('change', function () {
        $('#registrationTable').DataTable().ajax.reload();
    });

    var selectedRows = new Set();
    $('#registrationTable').on('change', '.registration-select', function () { this.checked ? selectedRows.add(this.value) : selectedRows.delete(this.value); updateSelectAll(); });
    $('#registration-select-all').on('change', function () { var checked = this.checked; $('.registration-select').each(function () { this.checked = checked; checked ? selectedRows.add(this.value) : selectedRows.delete(this.value); }); updateSelectAll(); });
    function updateSelectAll() {
        var rows = $('.registration-select');
        var checked = rows.filter(':checked').length;
        $('#registration-select-all').prop('checked', rows.length > 0 && checked === rows.length).prop('indeterminate', checked > 0 && checked < rows.length);
        $('#registrationTable').DataTable().button('.print-selected').enable(selectedRows.size > 0);
    }
    $('#registrationTable').on('draw.dt', function () { $('.registration-select').each(function () { this.checked = selectedRows.has(this.value); }); updateSelectAll(); });
    function exportSelected(format) {
        if (!selectedRows.size) { alert('Select at least one registration.'); return; }
        var form = $('<form>', {method:'POST', action:'{{ route('admin.registration-app.selected-export') }}'}).append($('<input>', {type:'hidden',name:'_token',value:'{{ csrf_token() }}'}), $('<input>', {type:'hidden',name:'format',value:format}));
        if (format === 'pdf') {
            form.attr('target', '_blank');
            form.append($('<input>', {type:'hidden', name:'selected_ids', value:JSON.stringify(Array.from(selectedRows))}));
        } else {
            selectedRows.forEach(function (id) { form.append($('<input>', {type:'hidden',name:'ids[]',value:id})); });
        }
        form.appendTo('body').trigger('submit').remove();
        if (format !== 'pdf') {
            setTimeout(function () { $('#registrationTable').DataTable().ajax.reload(null, false); }, 800);
        }
    }
    $('#registration-date-range').on('apply.daterangepicker', function () { $('#registrationTable').DataTable().ajax.reload(); });

    $(document).on('click', '.whatsapp-share', function () {
        var button = $(this);
        var mobile = String(button.data('mobile')).replace(/\D/g, '');

        if (mobile.length === 10) {
            mobile = '91' + mobile;
        }

        window.open('https://wa.me/' + mobile, '_blank', 'noopener');

        $.post(button.data('url'), {
            _token: '{{ csrf_token() }}'
        }).done(function () {
            $('#registrationTable').DataTable().ajax.reload(null, false);
        });
    });
});
</script>
@endsection

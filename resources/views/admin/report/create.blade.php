@extends('admin.layouts.app')

@section('title', 'Create Report')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<h5>Create Report</h5>

<div class="main-table-container">
    <form action="{{ route('admin.reports.store') }}" method="POST" class="row o-f-inp" id="reportForm">
        @csrf

        <div class="mb-3 col-lg-4">
            <label>Report Title <span class="text-danger">*</span></label>
            <input type="text" name="report_title" class="form-control shadow-none" value="{{ old('report_title') }}">
            @error('report_title') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-2">
            <label>No. of Rows <span class="text-danger">*</span></label>
            <input type="number" min="1" max="30" name="row_count" id="row_count" class="form-control shadow-none" value="{{ old('row_count', 3) }}">
            @error('row_count') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-2">
            <label>No. of Columns <span class="text-danger">*</span></label>
            <input type="number" min="1" max="15" name="column_count" id="column_count" class="form-control shadow-none" value="{{ old('column_count', 3) }}">
            @error('column_count') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-4 d-flex align-items-end">
            <button type="button" class="add-btn" id="generateGrid">Generate Grid</button>
        </div>

        <div class="mb-3 col-lg-12">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" value="1" id="send_to_all" name="send_to_all" {{ old('send_to_all') ? 'checked' : '' }}>
                <label class="form-check-label" for="send_to_all">Send to all users</label>
            </div>
        </div>

        <div class="mb-3 col-lg-12" id="recipientWrapper">
            <label>Select Users <span class="text-danger">*</span></label>
            <select name="recipient_user_ids[]" class="form-control shadow-none select2" multiple>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ in_array($user->id, old('recipient_user_ids', [])) ? 'selected' : '' }}>{{ $user->name }}{{ $user->email ? ' (' . $user->email . ')' : '' }}</option>
                @endforeach
            </select>
            @error('recipient_user_ids') <small style="color:red;">{{ $message }}</small> @enderror
            @error('recipient_user_ids.*') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="col-lg-12 mb-3">
            <label>Report Data</label>
            <div class="table-responsive">
                <table class="table table-bordered align-middle" id="reportGridTable"></table>
            </div>
        </div>

        <div class="col-lg-12">
            <button type="submit" class="submit-btn">Submit</button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const existingCells = @json(old('cell_data', []));

    function buildReportGrid() {
        const rows = parseInt(document.getElementById('row_count').value || '0', 10);
        const columns = parseInt(document.getElementById('column_count').value || '0', 10);
        const table = document.getElementById('reportGridTable');

        if (!rows || !columns) {
            table.innerHTML = '';
            return;
        }

        let html = '<tbody>';
        for (let row = 0; row < rows; row++) {
            html += '<tr>';
            for (let column = 0; column < columns; column++) {
                const value = existingCells[row] && typeof existingCells[row][column] !== 'undefined' ? existingCells[row][column] : '';
                html += '<td><input type="text" class="form-control shadow-none" name="cell_data[' + row + '][' + column + ']" value="' + String(value).replace(/"/g, '&quot;') + '"></td>';
            }
            html += '</tr>';
        }
        html += '</tbody>';
        table.innerHTML = html;
    }

    function toggleRecipients() {
        const isAllUsers = document.getElementById('send_to_all').checked;
        document.getElementById('recipientWrapper').style.display = isAllUsers ? 'none' : 'block';
    }

    $(document).ready(function () {
        $('.select2').select2({
            placeholder: 'Select users',
            width: '100%'
        });

        $('#generateGrid').on('click', buildReportGrid);
        $('#send_to_all').on('change', toggleRecipients);

        buildReportGrid();
        toggleRecipients();
    });
</script>
@endsection
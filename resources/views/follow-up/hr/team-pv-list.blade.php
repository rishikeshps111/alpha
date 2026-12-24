@extends('follow-up.hr.layout')
@section('title', 'Team PV List')
@push('head')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
    <style>
        .team-pv-card {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            width: 100%;
            min-height: 190px;
            padding: 26px;
            border: 0;
            border-radius: 28px;
            background: linear-gradient(115deg, #101d38 0%, #193577 58%, #2446a9 100%);
            text-align: left;
            box-shadow: 0 16px 30px #18367524;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform .2s ease, box-shadow .2s ease;
            cursor: pointer;
        }

        .team-pv-card::before,
        .team-pv-card::after {
            content: '';
            position: absolute;
            z-index: 0;
            border-radius: 50%;
            background: #b5caff1a;
            pointer-events: none;
        }

        .team-pv-card::before {
            width: 210px;
            height: 210px;
            top: -70px;
            right: -75px;
        }

        .team-pv-card::after {
            width: 120px;
            height: 120px;
            bottom: -45px;
            right: 10px;
        }

        .team-pv-card:hover {
            box-shadow: 0 20px 36px #18367538;
            transform: translateY(-3px);
        }

        .team-pv-card:focus-visible {
            outline: 3px solid #86a8ff;
            outline-offset: 3px;
        }

        .team-pv-icon {
            position: relative;
            z-index: 1;
            display: grid;
            place-items: center;
            flex: 0 0 80px;
            width: 80px;
            height: 80px;
            border: 0;
            border-radius: 22px;
            background: #ffffff2b;
            color: #fff;
        }

        .team-pv-icon i {
            font-size: 38px;
        }

        .team-pv-details {
            position: relative;
            z-index: 1;
            min-width: 0;
        }

        .team-pv-card h3 {
            margin: 0 0 6px;
            color: #fff;
            font-size: 25px;
            font-weight: 700;
        }

        .team-pv-card p {
            margin: 0;
            color: #f1f5ff;
            font-size: 17px;
            font-weight: 600;
        }

        .team-pv-card p strong {
            margin-left: 4px;
            color: #fff;
            font-size: 20px;
            font-weight: 800;
        }

        .team-pv-card .team-pv-month { margin-top: 5px; font-size: 14px; }
        .team-pv-card .team-pv-month strong { font-size: 16px; }

        @media (max-width: 575px) {
            .team-pv-card { min-height: 150px; padding: 20px; border-radius: 24px; gap: 16px; }
            .team-pv-icon { flex-basis: 64px; width: 64px; height: 64px; border-radius: 18px; }
            .team-pv-icon i { font-size: 30px; }
            .team-pv-card h3 { font-size: 21px; }
        }

    #pvYear + .select2-container, #pvMonth + .select2-container { width: 100% !important; }
    #pvYear + .select2-container .select2-selection--single,
    #pvMonth + .select2-container .select2-selection--single { height: 45px !important; border-radius: 8px; }
    #pvYear + .select2-container .select2-selection__rendered,
    #pvMonth + .select2-container .select2-selection__rendered { line-height: 43px !important; }
    #pvYear + .select2-container .select2-selection__arrow,
    #pvMonth + .select2-container .select2-selection__arrow { height: 43px !important; }

        #teamPvModal .modal-content {
            border: 0;
            border-radius: 10px;
            overflow: hidden;
        }

        #teamPvModal .modal-header {
            padding: 20px;
        }

        #teamPvModal .modal-title {
            color: #444;
            font-size: 23px;
            font-weight: 700;
        }

        #teamPvModal .modal-body {
            padding: 20px;
        }

        #teamPvModal .modal-footer {
            padding: 20px;
        }

        #teamPvModal .table-over {
            overflow-x: auto;
        }

        #teamPvModal table {
            width: 100%;
            border-collapse: collapse;
        }

        #teamPvModal thead th {
            padding: 16px 12px;
            background: #10566b;
            color: #fff;
            text-align: center;
            font-weight: 700;
            white-space: nowrap;
        }

        #teamPvModal tbody td {
            padding: 10px 12px;
            border: 1px solid #ddd;
            vertical-align: middle;
        }

        #pvRows td {
            min-width: 145px;
        }

        #pvRows td:first-child {
            min-width: 280px;
        }

        #pvRows td:nth-last-child(2) {
            min-width: 230px;
        }

        #pvRows td:last-child {
            min-width: 85px;
            text-align: center;
        }

        #teamPvModal .pv-contact-links {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        #teamPvModal .pv-contact-links a {
            color: #17324d !important;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }

        #teamPvModal .pv-contact-links a:hover {
            text-decoration: underline;
        }

        #teamPvModal .pv-contact-links .pv-whatsapp {
            color: #087d32 !important;
        }

        #teamPvModal .pv-contact-links i {
            color: inherit !important;
            font-size: 18px;
        }

        #teamPvModal .remove-pv-row {
            color: #fff;
            background: #dc3545;
            border-color: #dc3545;
        }

        #teamPvModal .remove-pv-row:hover {
            background: #b02a37;
        }

        #pvRows .form-control,
        #pvRows .form-select {
            height: 55px;
            border-radius: 9px;
            font-size: 16px;
        }

        #pvRows .pv-date {
            min-width: 260px;
            background: #fff;
            cursor: pointer;
        }

        #pvRows .select2-container {
            width: 100% !important;
        }

        #pvRows .select2-selection--single {
            height: 55px !important;
            border-radius: 9px;
        }

        #pvRows .select2-selection__rendered {
            line-height: 53px !important;
        }

        #pvRows .select2-selection__arrow {
            height: 53px !important;
        }

        #teamPvModal #pvLine+.select2-container {
            width: 100% !important;
        }

        #teamPvModal #pvLine+.select2-container .select2-selection--single {
            height: 45px !important;
            border-radius: 8px;
        }

        #teamPvModal #pvLine+.select2-container .select2-selection__rendered {
            line-height: 43px !important;
        }

        #teamPvModal #pvLine+.select2-container .select2-selection__arrow {
            height: 43px !important;
        }

        #addPvRow {
            padding: 8px 18px;
            border: 0;
            border-radius: 8px;
            background: #005b82;
            color: #fff;
        }

        #teamPvModal .submit-btn {
            min-width: 185px;
            background: #008000;
        }

        #teamPvModal .pv-total-badge {
            padding: 10px 18px;
            border-radius: 9px;
            background: orangered;
            color: #fff;
            font-weight: 700;
        }
    </style>
@endpush
@section('content')
    <div class="col-lg-12 mb-3">
        <div class="main-table-container">
            <form method="GET" action="{{ route('follow-up.hr.team-pv.index') }}" class="row align-items-end">
                <div class="col-lg-4 mb-3 o-f-inp"><label for="pvYear">Filter by Year</label><select id="pvYear" name="year"
                        class="form-select shadow-none">
                        <option value="">All years</option>@foreach($years as $year)
                            <option value="{{ $year }}" @selected((string) request('year') === (string) $year)>{{ $year }}
                        </option>@endforeach
                    </select></div>
                <div class="col-lg-4 mb-3 o-f-inp"><label for="pvMonth">Filter by Month</label><select id="pvMonth"
                        name="month" class="form-select shadow-none">
                        <option value="">All months</option>@foreach(range(1, 12) as $month)
                            <option value="{{ $month }}" @selected((int) request('month') === $month)>
                                {{ \Carbon\Carbon::createFromDate(2000, $month, 1)->format('F') }}
                        </option>@endforeach
                    </select></div>
                <div class="col-lg-4 mb-3 d-flex justify-content-lg-end align-items-end"><button id="createTeamPv"
                        type="button" class="add-btn m-0">Create New Line</button></div>
            </form>
        </div>
    </div>
    <div class="col-12"><div id="teamPvCards" class="row" aria-live="polite">@include('follow-up.hr.partials.team-pv-cards')</div></div>
    <div class="modal fade" id="teamPvModal" tabindex="-1" aria-labelledby="teamPvModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="teamPvModalTitle">Create New Line</h5><button type="button"
                        class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="teamPvForm" method="POST" action="{{ route('follow-up.hr.team-pv.store') }}">@csrf<div
                        id="pvMethod"></div><input id="pvRecordId" type="hidden" name="record_id">
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-4 o-f-inp"><label for="pvLine">Line</label><select id="pvLine" name="line_id"
                                    class="form-select shadow-none" required>
                                    <option value="">Select Line</option>@foreach($availableLines as $line)
                                    <option value="{{ $line->id }}" data-used="{{ $line->team_pv_exists ? '1' : '0' }}">{{ $line->name }}</option>@endforeach
                                </select></div>
                        </div>
                        <div class="table-container">
                            <div class="table-over">
                                <table class="align-middle mb-0 table tble-cstm table-img-logo nowrap-th">
                                    <thead>
                                        <tr>
                                            <th>Days</th>
                                            <th>Name</th>
                                            <th>Distributor ID</th>
                                            <th>PV</th>
                                            <th>Call</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="pvRows"></tbody>
                                </table>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3"><button id="addPvRow"
                                type="button">Add</button><span class="pv-total-badge">Total PV: <span
                                    id="pvTotal">0.00</span></span></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">Close</button><button type="submit"
                            class="submit-btn m-0">Submit</button></div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(function () {
            const success = @json(session('success'));
            const error = @json($errors->first());
            const previous = @json(old());
            if (success) Swal.fire({ title: 'Success', text: success, icon: 'success' });
            if (error) Swal.fire({ title: 'Error', text: error, icon: 'error' });

            const base = @json(route('follow-up.hr.team-pv.index'));
            const cards = $('#teamPvCards');
            const yearFilter = $('#pvYear');
            const monthFilter = $('#pvMonth');
            yearFilter.add(monthFilter).select2({ width: '100%', minimumResultsForSearch: 0 });
            let filterRequest = null;
            let filterSequence = 0;
            function loadFilteredCards() {
                const year = yearFilter.val();
                const month = monthFilter.val();
                const sequence = ++filterSequence;
                if (filterRequest) filterRequest.abort();
                cards.attr('aria-busy', 'true').addClass('opacity-50');
                filterRequest = $.ajax({ url: base, method: 'GET', dataType: 'json', data: { year, month } })
                    .done(response => {
                        if (sequence !== filterSequence) return;
                        cards.html(response.html);
                        const url = new URL(window.location.href);
                        if (year) url.searchParams.set('year', year); else url.searchParams.delete('year');
                        if (month) url.searchParams.set('month', month); else url.searchParams.delete('month');
                        window.history.replaceState({}, '', url);
                    })
                    .fail((xhr, status) => {
                        if (status !== 'abort') Swal.fire({ title: 'Error', text: 'Unable to filter Team PV.', icon: 'error' });
                    })
                    .always(() => {
                        if (sequence === filterSequence) cards.removeAttr('aria-busy').removeClass('opacity-50');
                    });
            }
            yearFilter.add(monthFilter).on('change', loadFilteredCards);
            const users = @json($assignmentUsers);
            const userById = new Map(users.map(user => [String(user.id), user]));
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('teamPvModal'));
            const rows = document.getElementById('pvRows');
            const form = document.getElementById('teamPvForm');
            const line = document.getElementById('pvLine');
            $(line).select2({ width: '100%', dropdownParent: $('#teamPvModal'), placeholder: 'Select Line' });

            function refreshUserOptions() {
                const selects = [...rows.querySelectorAll('.pv-user')];
                const used = new Set(selects.map(select => select.value).filter(Boolean));
                selects.forEach(select => {
                    [...select.options].forEach(option => {
                        option.disabled = !!option.value && option.value !== select.value && used.has(option.value);
                    });
                    $(select).trigger('change.select2');
                });
                document.getElementById('addPvRow').disabled = users.every(person => used.has(String(person.id)));
            }

            function contactLink(container, number, whatsapp) {
                const digits = String(number || '').replace(/\D/g, '');
                if (!digits) return;
                const link = document.createElement('a');
                link.className = whatsapp ? 'pv-whatsapp' : 'pv-phone';
                link.href = whatsapp ? 'https://wa.me/' + (digits.length === 10 ? '91' + digits : digits) : 'tel:+' + digits;
                if (whatsapp) { link.target = '_blank'; link.rel = 'noopener noreferrer'; }
                const icon = document.createElement('i');
                icon.className = whatsapp ? 'fa-brands fa-whatsapp' : 'fa-solid fa-mobile-screen-button';
                link.append(icon, ' ' + number);
                container.append(link);
            }
            function refreshContact(row, person) {
                row.querySelector('.pv-distributor').value = person?.distributor_id || '';
                const contact = row.querySelector('.pv-contact-links');
                contact.replaceChildren();
                contactLink(contact, person?.phone, false);
                contactLink(contact, person?.whatsapp_no, true);
                if (!contact.childNodes.length) contact.textContent = '—';
            }
            function total() {
                const cents = [...rows.querySelectorAll('.pv-value')].reduce((sum, input) =>
                    sum + Math.round((Number(input.value) || 0) * 100), 0);
                document.getElementById('pvTotal').textContent = (cents / 100).toFixed(2);
            }
            function defaultEndDate(start) {
                const daysInNextMonth = new Date(start.getFullYear(), start.getMonth() + 2, 0).getDate();
                const end = new Date(start.getFullYear(), start.getMonth() + 1, Math.min(start.getDate(), daysInNextMonth));
                end.setDate(end.getDate() - 1);
                return end;
            }
            function addRow(selected = null) {
                const row = document.createElement('tr');
                row.innerHTML = '<td><input type="text" class="form-control pv-date" placeholder="Select date range" aria-label="Date range" readonly>' +
                    '<input type="hidden" class="pv-start"><input type="hidden" class="pv-end"></td>' +
                    '<td><select class="form-select pv-user" required><option value="">Select Name</option></select></td>' +
                    '<td><input type="text" class="form-control pv-distributor" disabled></td>' +
                    '<td><input type="number" class="form-control pv-value" min="0" max="9999999999.99" step="0.01" required></td>' +
                    '<td class="pv-contact"><span class="pv-contact-links"></span></td>' +
                    '<td><button type="button" class="btn btn-sm btn-danger remove-pv-row" aria-label="Remove row"><i class="fa-solid fa-trash"></i></button></td>';
                rows.append(row);
                const dateInput = row.querySelector('.pv-date');
                const picker = flatpickr(dateInput, {
                    mode: 'range', dateFormat: 'd-m-Y', allowInput: false, disableMobile: true,
                    onChange: (dates, value, instance) => {
                        const start = dates[0];
                        const end = dates[1] || (start ? defaultEndDate(start) : null);
                        row.querySelector('.pv-start').value = start ? instance.formatDate(start, 'Y-m-d') : '';
                        row.querySelector('.pv-end').value = end ? instance.formatDate(end, 'Y-m-d') : '';
                        if (start && !dates[1]) {
                            dateInput.value = instance.formatDate(start, 'd-m-Y') + ' to ' + instance.formatDate(end, 'd-m-Y');
                        }
                    },
                    onClose: (dates, value, instance) => {
                        if (dates.length === 1) instance.setDate([dates[0], defaultEndDate(dates[0])], false);
                    },
                });
                if (selected?.start_date && selected?.end_date) {
                    picker.setDate([selected.start_date, selected.end_date], false, 'Y-m-d');
                    row.querySelector('.pv-start').value = selected.start_date;
                    row.querySelector('.pv-end').value = selected.end_date;
                }
                const select = row.querySelector('.pv-user');
                users.forEach(person => select.add(new Option(person.name + ' (' + person.distributor_id + ')', person.id)));
                if (selected && !userById.has(String(selected.user_id))) {
                    select.add(new Option((selected.name || 'Deleted user') + ' (' + (selected.distributor_id || '') + ')', selected.user_id));
                }
                $(select).select2({ width: '100%', dropdownParent: $('#teamPvModal'), placeholder: 'Select Name' });
                if (selected) {
                    $(select).val(String(selected.user_id)).trigger('change');
                    row.querySelector('.pv-value').value = selected.pv;
                    refreshContact(row, userById.get(String(selected.user_id)) || selected);
                }
                $(select).on('change', () => {
                    if (select.value && [...rows.querySelectorAll('.pv-user')].some(other => other !== select && other.value === select.value)) {
                        $(select).val('').trigger('change.select2');
                        Swal.fire({ title: 'Already added', text: 'This user is already in the line.', icon: 'warning' });
                    }
                    refreshContact(row, userById.get(select.value));
                    refreshUserOptions();
                });
                row.querySelector('.pv-value').addEventListener('input', total);
                row.querySelector('.remove-pv-row').addEventListener('click', () => { $(select).select2('destroy'); picker.destroy(); row.remove(); refreshUserOptions(); total(); });
                refreshUserOptions();
                total();
            }
            function resetForm() {
                form.action = base;
                document.getElementById('pvMethod').replaceChildren();
                document.getElementById('pvRecordId').value = '';
                document.getElementById('teamPvModalTitle').textContent = 'Create New Line';
                $(line).prop('disabled', false);
                line.querySelectorAll('option[data-existing]').forEach(option => option.remove());
                $(line).val('').trigger('change.select2');
                $(rows).find('.pv-user').each(function () { $(this).select2('destroy'); });
                rows.querySelectorAll('.pv-date').forEach(input => input._flatpickr?.destroy());
                rows.replaceChildren();
                addRow();
            }
            function replaceRows(items) {
                $(rows).find('.pv-user').each(function () { $(this).select2('destroy'); });
                rows.querySelectorAll('.pv-date').forEach(input => input._flatpickr?.destroy());
                rows.replaceChildren();
                items.forEach(addRow);
                total();
            }
            function loadRecord(url, previousInput = null) {
                $.get(url).done(response => {
                    const item = response.data;
                    resetForm();
                    form.action = base + '/' + item.id;
                    const method = document.createElement('input');
                    method.type = 'hidden'; method.name = '_method'; method.value = 'PUT';
                    document.getElementById('pvMethod').replaceChildren(method);
                    document.getElementById('pvRecordId').value = item.id;
                    document.getElementById('teamPvModalTitle').textContent = 'Edit ' + item.line_name;
                    if (!line.querySelector(`option[value="${item.line_id}"]`)) {
                        const existingLine = new Option(item.line_name, item.line_id, true, true);
                        existingLine.dataset.existing = '1';
                        line.add(existingLine);
                    }
                    $(line).val(String(item.line_id)).prop('disabled', true).trigger('change.select2');
                    const priorRows = previousInput?.rows ? Object.values(previousInput.rows).map(row =>
                        ({ ...item.rows.find(saved => String(saved.user_id) === String(row.user_id)), ...row })) : item.rows;
                    replaceRows(priorRows);
                    modal.show();
                }).fail(() => Swal.fire({ title: 'Error', text: 'Unable to load Team PV.', icon: 'error' }));
            }
            $('#createTeamPv').on('click', () => {
                if (!line.querySelector('option[value]:not([value=""]):not([data-existing])')) {
                    Swal.fire({
                        title: 'No lines configured',
                        text: 'Add a line in Line Settings before creating a Team PV record.',
                        icon: 'info',
                        showCancelButton: true,
                        confirmButtonText: 'Open Line Settings',
                    }).then(result => {
                        if (result.isConfirmed) window.location.href = @json(route('follow-up.hr.lines.index'));
                    });
                    return;
                }
                if (!users.length) {
                    Swal.fire({
                        title: 'No users available',
                        text: 'Add a user in Create New ID before creating a Team PV record.',
                        icon: 'info',
                        showCancelButton: true,
                        confirmButtonText: 'Open Create New ID',
                    }).then(result => {
                        if (result.isConfirmed) window.location.href = @json(route('follow-up.hr.create-new-id.index'));
                    });
                    return;
                }
                resetForm();
                modal.show();
            });
            $('#addPvRow').on('click', () => addRow());
            cards.on('click', '.open-team-pv', function () {
                loadRecord(this.dataset.url);
            });
            if (previous.rows) {
                if (previous.record_id) {
                    loadRecord(base + '/' + previous.record_id, previous);
                } else {
                    resetForm();
                    $(line).val(previous.line_id || '').trigger('change.select2');
                    replaceRows(Object.values(previous.rows));
                    modal.show();
                }
            }
            form.addEventListener('submit', event => {
                if (!document.getElementById('pvRecordId').value && line.selectedOptions[0]?.dataset.used === '1') {
                    event.preventDefault();
                    Swal.fire({ title: 'Line already used', text: 'This line already has a Team PV record. Open its card to edit it.', icon: 'warning' });
                    return;
                }
                const rowElements = [...rows.querySelectorAll('tr')];
                if (!rowElements.length) {
                    event.preventDefault();
                    Swal.fire({ title: 'Error', text: 'Add at least one user.', icon: 'error' });
                    return;
                }
                if (rowElements.some(row => !row.querySelector('.pv-start').value || !row.querySelector('.pv-end').value)) {
                    event.preventDefault();
                    Swal.fire({ title: 'Error', text: 'Select a start and end date for every row.', icon: 'error' });
                    return;
                }
                rowElements.forEach((row, index) => {
                    row.querySelector('.pv-user').name = `rows[${index}][user_id]`;
                    row.querySelector('.pv-value').name = `rows[${index}][pv]`;
                    row.querySelector('.pv-start').name = `rows[${index}][start_date]`;
                    row.querySelector('.pv-end').name = `rows[${index}][end_date]`;
                });
            });
        });
    </script>
@endpush

<!DOCTYPE html>
<html lang="en">
@section('head_extra')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
    <style>
        .follow-up-hr-list .tb-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem
        }

        .follow-up-hr-list .tb-title h5 {
            margin-bottom: .25rem
        }

        .follow-up-hr-list .tb-title small {
            display: block
        }

        .follow-up-hr-list .dataTables_length label,
        .follow-up-hr-list .dataTables_filter label {
            display: flex;
            align-items: center;
            gap: .5rem;
            margin: 0
        }

        .follow-up-hr-list .dataTables_length select {
            width: auto;
            margin: 0
        }

        .follow-up-hr-list .dataTables_filter input {
            width: 220px;
            max-width: 100%;
            margin: 0
        }

        .follow-up-hr-list .dataTables_wrapper>.row:first-child {
            align-items: center;
            margin-bottom: 1rem
        }

        @media(max-width:575px) {
            .follow-up-hr-list .tb-title {
                align-items: flex-start
            }

            .follow-up-hr-list .dataTables_filter input {
                width: 150px
            }
        }
    </style>
@endsection
@include('admin.layouts.header')

<body class="bodybg-img">
    <aside id="sidebar" class="sidebar">
        <div class="sidebar-blur">
            <div class="sidebar-cont">
                <div class="app-logo"><a href="{{ route('follow-up.hrs.index') }}"
                        class="logo d-flex align-items-center"><img
                            src="{{ asset(\App\Models\SiteSetting::first()?->logo ?: 'assets/img/logo.jpg') }}"
                            alt=""></a></div>
                <ul class="sidebar-nav" id="sidebar-nav">
                    <li class="nav-item">
                        <a class="nav-link" data-bs-target="#follow-up-nav" data-bs-toggle="collapse" href="#"
                            aria-expanded="true" aria-controls="follow-up-nav"><i
                                class="fa-solid fa-user-plus"></i><span>Follow Up</span><i
                                class="bi bi-chevron-down ms-auto"></i></a>
                        <ul id="follow-up-nav" class="nav-content collapse show sub-menu" data-bs-parent="#sidebar-nav">
                            <li><a href="{{ route('follow-up.hrs.index') }}" class="active"><i
                                        class="fa-solid fa-arrow-up-right-from-square"></i><span>Manage HR</span></a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <form action="{{ route('follow-up.logout') }}" method="POST">@csrf<button
                                class="nav-link collapsed border-0 bg-transparent w-100 text-start" type="submit"><i
                                    class="fa-solid fa-right-from-bracket"></i><span>Logout</span></button></form>
                    </li>
                </ul>
            </div>
        </div>
    </aside>
    <div class="main-content">
        <div class="topbar">
            <h5 class="mb-0">Manage HR</h5>
            <div class="top-right-end"><span>{{ Auth::guard('follow_up_admin')->user()->user?->name }}</span>
                @if(Auth::guard('admin')->check() && (int) session('follow_up_impersonator') === Auth::guard('admin')->id())
                    <form action="{{ route('follow-up.back-to-admin') }}" method="POST">@csrf<button class="btn btn-outline-primary btn-sm" type="submit"><i class="fa-solid fa-arrow-left me-1"></i>Back to Super Admin</button></form>
                @endif
                <form action="{{ route('follow-up.logout') }}" method="POST">@csrf<button class="btn btn-danger btn-sm"
                        type="submit"><i class="fa-solid fa-right-from-bracket me-1"></i>Logout</button></form>
            </div>
        </div>
        <div class="page-content">
            <section class="section dashboard section-top-padding">
                <div class="main-table-container mb-3">
                    <form id="followUpHrForm" class="row align-items-end o-f-inp">
                        <input type="hidden" id="followUpHrId">
                        <div class="col-lg-4 mb-3"><label for="followUpHrUser">Select HR Name</label><select
                                id="followUpHrUser" class="form-select shadow-none" required></select></div>
                        <div class="col-lg-4 mb-3"><label for="followUpHrDistributor">Distributor ID</label><input
                                id="followUpHrDistributor" type="text" class="form-control shadow-none" disabled></div>
                        <div class="col-lg-4 mb-3"><label for="followUpHrPasscode">Passcode</label><input
                                id="followUpHrPasscode" type="text" class="form-control shadow-none" maxlength="255"
                                required></div>
                        <div id="followUpHrErrors" class="col-12 text-danger small mb-2"></div>
                        <div class="col-12 text-end"><button id="cancelFollowUpHr" type="button"
                                class="btn btn-outline-secondary d-none">Cancel</button> <button id="saveFollowUpHr"
                                type="submit" class="add-btn"><i class="fa-solid fa-plus me-1"></i><span>Add
                                    HR</span></button></div>
                    </form>
                </div>
                <div class="main-table-container follow-up-hr-list">
                    <div class="tb-title">
                        <div>
                            <h5>HR List</h5><small>Manage HR access</small>
                        </div><span id="followUpHrCount">0 HRs</span>
                    </div>
                    <div class="table-container">
                        <div class="table-over">
                            <table id="followUpHrsTable" class="align-middle mb-0 table tble-cstm nowrap-th w-100">
                                <thead>
                                    <tr>
                                        <th class="text-center">SL No</th>
                                        <th>HR Name</th>
                                        <th>Distributor ID</th>
                                        <th>Passcode</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(function () {
            const base = @json(route('follow-up.hrs.index')), usersUrl = @json(route('follow-up.hrs.users')), csrf = @json(csrf_token()), user = $('#followUpHrUser');
            user.select2({ width: '100%', placeholder: 'Search yourself or direct TM/DM downline', allowClear: true, ajax: { url: usersUrl, dataType: 'json', delay: 250, data: p => ({ q: p.term || '' }), processResults: d => d } });
            user.on('select2:select', e => $('#followUpHrDistributor').val(e.params.data.distributor_id || ''));
            user.on('select2:clear', () => $('#followUpHrDistributor').val(''));
            $('#followUpHrsTable').on('xhr.dt', function (e, s, json) { if (!json) return; const n = Number(json.recordsTotal) || 0; $('#followUpHrCount').text(n + ' ' + (n === 1 ? 'HR' : 'HRs')); });
            const table = $('#followUpHrsTable').DataTable({
                processing: true, serverSide: true, ajax: base, order: [[1, 'asc']], columnDefs: [{ targets: [0, 4], className: 'text-center' }], columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false }, { data: 'user_name', orderable: false }, { data: 'distributor_id', orderable: false }, { data: 'passcode', orderable: false, searchable: false }, { data: 'action', orderable: false, searchable: false }
                ]
            });
            function reset() { $('#followUpHrForm')[0].reset(); $('#followUpHrId').val(''); user.val(null).trigger('change'); $('#followUpHrDistributor,#followUpHrErrors').val('').text(''); $('#cancelFollowUpHr').addClass('d-none'); $('#saveFollowUpHr span').text('Add HR'); }
            $('#cancelFollowUpHr').on('click', reset);
            $('#followUpHrsTable').on('click', '.follow-up-hr-edit', function () { $.get(base + '/' + $(this).data('id')).done(r => { const d = r.data; reset(); $('#followUpHrId').val(d.id); user.append(new Option(d.user_name + ' (' + d.distributor_id + ')', d.user_id, true, true)).trigger('change'); $('#followUpHrDistributor').val(d.distributor_id); $('#followUpHrPasscode').val(d.passcode || ''); $('#cancelFollowUpHr').removeClass('d-none'); $('#saveFollowUpHr span').text('Update HR'); window.scrollTo({ top: 0, behavior: 'smooth' }); }).fail(() => Swal.fire('Error', 'Unable to load HR.', 'error')); });
            $('#followUpHrForm').on('submit', function (e) { e.preventDefault(); const id = $('#followUpHrId').val(); $('#saveFollowUpHr').prop('disabled', true); $.ajax({ url: id ? base + '/' + id : base, method: 'POST', data: { _token: csrf, ...(id ? { _method: 'PUT' } : {}), user_id: user.val(), passcode: $('#followUpHrPasscode').val() } }).done(r => { reset(); table.ajax.reload(null, false); Swal.fire('Success', r.message, 'success'); }).fail(xhr => $('#followUpHrErrors').text(Object.values(xhr.responseJSON?.errors || {}).flat().join(' ') || xhr.responseJSON?.message || 'Unable to save HR.')).always(() => $('#saveFollowUpHr').prop('disabled', false)); });
            $('#followUpHrsTable').on('click', '.follow-up-hr-delete', function () { const id = $(this).data('id'); Swal.fire({ title: 'Delete HR?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#dc3545' }).then(result => { if (!result.isConfirmed) return; $.ajax({ url: base + '/' + id, method: 'POST', data: { _token: csrf, _method: 'DELETE' } }).done(r => { table.ajax.reload(null, false); if ($('#followUpHrId').val() == id) reset(); Swal.fire('Deleted', r.message, 'success'); }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Unable to delete HR.', 'error')); }); });
        });
    </script>
</body>

</html>

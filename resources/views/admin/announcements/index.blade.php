@extends('admin.layouts.app')

@section('content')
<div class="pagetitle"><h1>Announcements</h1></div>
<section class="section dashboard section-top-padding">
    <div class="main-table-container">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="add-btn" id="addAnnouncement"><i class="fa-solid fa-plus me-1"></i>Add Announcement</button>
        </div>
        <table id="announcementsTable" class="table table-striped align-middle w-100">
            <thead><tr><th>#</th><th>Announcement Title</th><th>Position</th><th>Status</th><th>Action</th></tr></thead>
        </table>
    </div>
</section>

<div class="modal fade" id="announcementModal" tabindex="-1" aria-labelledby="announcementModalTitle" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <form id="announcementForm">
            <div class="modal-header"><h5 class="modal-title text-dark" id="announcementModalTitle">Add Announcement</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" id="announcementId">
                <div class="mb-3"><label for="announcementTitle" class="form-label">Announcement Title <span class="text-danger">*</span></label><input id="announcementTitle" name="title" class="form-control" maxlength="255" required></div>
                <div class="mb-3"><label for="announcementDescription" class="form-label">Description</label><textarea id="announcementDescription" name="description" class="form-control" rows="5" maxlength="20000"></textarea></div>
                <div class="mb-3"><label for="announcementPosition" class="form-label">Position <span class="text-danger">*</span></label><input id="announcementPosition" name="position" class="form-control" type="number" min="0" required></div>
                <div class="form-check form-switch"><input class="form-check-input" id="announcementStatus" name="status" type="checkbox" checked><label class="form-check-label" for="announcementStatus">Active</label></div>
                <div id="announcementErrors" class="text-danger small mt-3"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-primary" id="announcementSave">Save</button></div>
        </form>
    </div></div>
</div>
@endsection

@section('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function () {
    const csrfToken = '{{ csrf_token() }}';
    const baseUrl = '{{ url('admin/announcements') }}';
    const modalElement = document.getElementById('announcementModal');
    const modal = new bootstrap.Modal(modalElement);
    const table = $('#announcementsTable').DataTable({
        processing: true, serverSide: true, ajax: '{{ route('admin.announcements.index') }}',
        order: [[2, 'asc']],
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'title', name: 'title'},
            {data: 'position', name: 'position'},
            {data: 'status', name: 'status', orderable: false, searchable: false},
            {data: 'action', name: 'action', orderable: false, searchable: false}
        ]
    });

    function resetForm() {
        $('#announcementForm')[0].reset();
        $('#announcementId').val(''); $('#announcementStatus').prop('checked', true);
        $('#announcementErrors').empty();
    }
    $('#addAnnouncement').on('click', function () { resetForm(); $('#announcementModalTitle').text('Add Announcement'); modal.show(); });

    $('#announcementsTable').on('click', '.announcement-edit', function () {
        resetForm(); const id = $(this).data('id');
        $.get(baseUrl + '/' + id).done(function (response) {
            const announcement = response.data;
            $('#announcementId').val(announcement.id); $('#announcementTitle').val(announcement.title);
            $('#announcementDescription').val(announcement.description || '');
            $('#announcementPosition').val(announcement.position); $('#announcementStatus').prop('checked', announcement.status === 'active');
            $('#announcementModalTitle').text('Edit Announcement'); modal.show();
        }).fail(function () { Swal.fire('Error', 'Unable to load announcement details.', 'error'); });
    });

    $('#announcementForm').on('submit', function (event) {
        event.preventDefault();
        const id = $('#announcementId').val();
        const payload = { title: $('#announcementTitle').val(), description: $('#announcementDescription').val(), position: $('#announcementPosition').val(), status: $('#announcementStatus').is(':checked') ? 'active' : 'inactive', _token: csrfToken };
        if (id) payload._method = 'PUT';
        $('#announcementSave').prop('disabled', true);
        $.post(id ? baseUrl + '/' + id : baseUrl, payload).done(function (response) {
            modal.hide(); table.ajax.reload(null, false); Swal.fire('Success', response.message, 'success');
        }).fail(function (xhr) {
            const errors = xhr.responseJSON?.errors || {}; const message = Object.values(errors).flat().join('<br>') || xhr.responseJSON?.message || 'Unable to save announcement.';
            $('#announcementErrors').html(message);
        }).always(function () { $('#announcementSave').prop('disabled', false); });
    });

    $('#announcementsTable').on('change', '.announcement-status', function () {
        const checkbox = $(this), id = checkbox.data('id'), status = checkbox.is(':checked') ? 'active' : 'inactive';
        $.ajax({url: baseUrl + '/' + id + '/status', method: 'POST', data: {_token: csrfToken, _method: 'PATCH', status: status}})
            .done(function (response) { Swal.fire({toast:true, position:'top-end', icon:'success', title:response.message, showConfirmButton:false, timer:1800}); })
            .fail(function (xhr) { checkbox.prop('checked', !checkbox.is(':checked')); Swal.fire('Error', xhr.responseJSON?.message || 'Unable to update status.', 'error'); });
    });

    $('#announcementsTable').on('click', '.announcement-delete', function () {
        const id = $(this).data('id');
        Swal.fire({title:'Delete announcement?', text:'This action cannot be undone.', icon:'warning', showCancelButton:true, confirmButtonText:'Delete', confirmButtonColor:'#dc3545'}).then(function (result) {
            if (!result.isConfirmed) return;
            $.ajax({url: baseUrl + '/' + id, method:'POST', data:{_token:csrfToken, _method:'DELETE'}}).done(function (response) {
                table.ajax.reload(null, false); Swal.fire('Deleted', response.message, 'success');
            }).fail(function (xhr) { Swal.fire('Error', xhr.responseJSON?.message || 'Unable to delete announcement.', 'error'); });
        });
    });
});
</script>
@endsection

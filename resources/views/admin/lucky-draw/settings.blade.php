@extends('admin.layouts.app')
@section('title', 'Lucky Draw Settings')
@section('content')
<div class="pagetitle"><h1>Lucky Draw Settings</h1></div>
<section class="section dashboard section-top-padding"><div class="main-table-container">
    <div class="row align-items-end mb-3"><div class="col-md-4 o-f-inp"><label for="statusFilter">Filter by Status</label><select id="statusFilter" class="form-select shadow-none"><option value="">All statuses</option><option value="enabled">Enabled</option><option value="disabled">Disabled</option></select></div><div class="col-md-8 text-md-end mt-3 mt-md-0"><button type="button" class="add-btn" id="addGame"><i class="fa-solid fa-plus me-1"></i>Add Lucky Draw Game</button></div></div>
    <div class="table-container"><div class="table-over"><table id="gamesTable" class="align-middle mb-0 table tble-cstm nowrap-th w-100"><thead><tr><th class="text-center">SL NO</th><th>Game Name</th><th>Status</th><th class="text-center">Action</th></tr></thead></table></div></div>
</div></section>
<div class="modal fade" id="gameModal" tabindex="-1" aria-labelledby="gameModalTitle" aria-hidden="true"><div class="modal-dialog"><div class="modal-content"><form id="gameForm">
    <div class="modal-header"><h5 class="modal-title text-dark" id="gameModalTitle">Add Lucky Draw Game</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body o-f-inp"><input type="hidden" id="gameId"><div class="mb-3"><label for="gameName">Game Name <span class="text-danger">*</span></label><input id="gameName" class="form-control" maxlength="255" required></div><div class="mb-3"><label for="gameStatus">Status</label><select id="gameStatus" class="form-select"><option value="1">Enabled</option><option value="0">Disabled</option></select></div><div id="gameErrors" class="text-danger small"></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="submit-btn" id="saveGame">Save</button></div>
</form></div></div></div>
@endsection
@section('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script><script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script><script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function () {
    $('#statusFilter').select2({width:'100%',minimumResultsForSearch:Infinity});
    $('#gameStatus').select2({width:'100%',minimumResultsForSearch:Infinity,dropdownParent:$('#gameModal')});
    const base = @json(url('admin/lucky-draw/settings')), csrf = @json(csrf_token());
    const modal = new bootstrap.Modal(document.getElementById('gameModal'));
    const table = $('#gamesTable').DataTable({processing:true,serverSide:true,ajax:{url:base,data:d=>{d.status=$('#statusFilter').val();}},order:[[1,'asc']],columnDefs:[{targets:[0,3],className:'text-center'}],columns:[
        {data:'DT_RowIndex',orderable:false,searchable:false},{data:'name',name:'name'},{data:'is_enabled',name:'is_enabled',searchable:false},{data:'action',orderable:false,searchable:false}
    ]});
    function reset() { $('#gameForm')[0].reset(); $('#gameId').val(''); $('#gameStatus').val('1').trigger('change'); $('#gameErrors').empty(); }
    function error(xhr) { const errors=xhr.responseJSON?.errors || {}; $('#gameErrors').text(Object.values(errors).flat().join(' ') || xhr.responseJSON?.message || 'Unable to save game.'); }
    $('#statusFilter').on('change',()=>table.ajax.reload());
    $('#addGame').on('click',()=>{reset();$('#gameModalTitle').text('Add Lucky Draw Game');modal.show();});
    $('#gamesTable').on('click','.lucky-game-edit',function(){reset();$.get(base+'/'+$(this).data('id')).done(r=>{ $('#gameId').val(r.data.id);$('#gameName').val(r.data.name);$('#gameStatus').val(r.data.is_enabled?'1':'0').trigger('change');$('#gameModalTitle').text('Edit Lucky Draw Game');modal.show();}).fail(()=>Swal.fire('Error','Unable to load game.','error'));});
    $('#gameForm').on('submit',function(e){e.preventDefault();const id=$('#gameId').val();$('#saveGame').prop('disabled',true);$.ajax({url:id?base+'/'+id:base,method:'POST',data:{_token:csrf,...(id?{_method:'PUT'}:{}),name:$('#gameName').val(),is_enabled:$('#gameStatus').val()}}).done(r=>{modal.hide();table.ajax.reload(null,false);Swal.fire('Success',r.message,'success');}).fail(error).always(()=>$('#saveGame').prop('disabled',false));});
    $('#gamesTable').on('click','.lucky-game-delete',function(){const id=$(this).data('id');Swal.fire({title:'Delete game?',text:'This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonText:'Delete',confirmButtonColor:'#dc3545'}).then(r=>{if(!r.isConfirmed)return;$.ajax({url:base+'/'+id,method:'POST',data:{_token:csrf,_method:'DELETE'}}).done(r=>{table.ajax.reload(null,false);Swal.fire('Deleted',r.message,'success');}).fail(xhr=>Swal.fire('Error',xhr.responseJSON?.message||'Unable to delete game.','error'));});});
});
</script>
@endsection

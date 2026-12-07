@extends('admin.layouts.app')
@section('title', 'Manage Admin')
@section('content')
<div class="pagetitle"><h1>Manage Admin</h1></div>
<section class="section dashboard section-top-padding">
    <div class="main-table-container mb-3">
        <form id="followUpAdminForm" class="row align-items-end o-f-inp">
            <input type="hidden" id="followUpAdminId">
            <div class="col-lg-4 mb-3"><label for="followUpUser">Select Name</label><select id="followUpUser" class="form-select shadow-none" required></select></div>
            <div class="col-lg-4 mb-3"><label for="followUpDistributor">Distributor ID</label><input id="followUpDistributor" type="text" class="form-control shadow-none" disabled></div>
            <div class="col-lg-4 mb-3"><label for="followUpAdminPasscode">Passcode</label><input id="followUpAdminPasscode" type="text" class="form-control shadow-none" maxlength="255" required></div>
            <div id="followUpAdminErrors" class="col-12 text-danger small mb-2"></div>
            <div class="col-12 text-end"><button id="cancelFollowUpAdmin" type="button" class="btn btn-outline-secondary d-none">Cancel</button> <button id="saveFollowUpAdmin" type="submit" class="add-btn"><i class="fa-solid fa-plus me-1"></i><span>Add Admin</span></button></div>
        </form>
    </div>
    <div class="main-table-container">
        <div class="tb-title"><div><h5>Admin List</h5><small>Manage admin access</small></div><span id="followUpAdminCount">0 Admins</span></div>
        <div class="table-container"><div class="table-over"><table id="followUpAdminsTable" class="align-middle mb-0 table tble-cstm nowrap-th w-100">
            <thead><tr><th class="text-center">SL No</th><th>Admin Name</th><th>Distributor ID</th><th>Passcode</th><th class="text-center">Action</th></tr></thead>
        </table></div></div>
    </div>
</section>
@endsection
@section('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function () {
    const base = @json(route('admin.follow-up.admins.index'));
    const usersUrl = @json(route('admin.follow-up.admins.users'));
    const csrf = @json(csrf_token());
    const user = $('#followUpUser');
    user.select2({width:'100%',placeholder:'Search name or Distributor ID',allowClear:true,ajax:{url:usersUrl,dataType:'json',delay:250,data:params=>({q:params.term||''}),processResults:data=>data}});
    user.on('select2:select', e => $('#followUpDistributor').val(e.params.data.distributor_id || ''));
    user.on('select2:clear', () => $('#followUpDistributor').val(''));
    $('#followUpAdminsTable').on('xhr.dt', function(e, settings, json) { if (!json) return; const count=Number(json.recordsTotal)||0;$('#followUpAdminCount').text(count+' '+(count===1?'Admin':'Admins')); });
    const table = $('#followUpAdminsTable').DataTable({processing:true,serverSide:true,ajax:base,order:[[1,'asc']],columnDefs:[{targets:[0,4],className:'text-center'}],columns:[
        {data:'DT_RowIndex',orderable:false,searchable:false},{data:'user_name',orderable:false},{data:'distributor_id',orderable:false},{data:'passcode',orderable:false,searchable:false},{data:'action',orderable:false,searchable:false}
    ]});
    function reset(){ $('#followUpAdminForm')[0].reset();$('#followUpAdminId').val('');user.val(null).trigger('change');$('#followUpDistributor,#followUpAdminErrors').val('').text('');$('#cancelFollowUpAdmin').addClass('d-none');$('#saveFollowUpAdmin span').text('Add Admin'); }
    $('#cancelFollowUpAdmin').on('click',reset);
    $('#followUpAdminsTable').on('click','.follow-up-admin-edit',function(){ $.get(base+'/'+$(this).data('id')).done(r=>{ const d=r.data;reset();$('#followUpAdminId').val(d.id);user.append(new Option(d.user_name+' ('+d.distributor_id+')',d.user_id,true,true)).trigger('change');$('#followUpDistributor').val(d.distributor_id);$('#followUpAdminPasscode').val(d.passcode);$('#cancelFollowUpAdmin').removeClass('d-none');$('#saveFollowUpAdmin span').text('Update Admin');window.scrollTo({top:0,behavior:'smooth'}); }).fail(()=>Swal.fire('Error','Unable to load admin.','error')); });
    $('#followUpAdminForm').on('submit',function(e){e.preventDefault();const id=$('#followUpAdminId').val();$('#saveFollowUpAdmin').prop('disabled',true);$.ajax({url:id?base+'/'+id:base,method:'POST',data:{_token:csrf,...(id?{_method:'PUT'}:{}),user_id:user.val(),passcode:$('#followUpAdminPasscode').val()}}).done(r=>{reset();table.ajax.reload(null,false);Swal.fire('Success',r.message,'success');}).fail(xhr=>$('#followUpAdminErrors').text(Object.values(xhr.responseJSON?.errors||{}).flat().join(' ')||xhr.responseJSON?.message||'Unable to save admin.')).always(()=>$('#saveFollowUpAdmin').prop('disabled',false));});
    $('#followUpAdminsTable').on('click','.follow-up-admin-delete',function(){const id=$(this).data('id');Swal.fire({title:'Delete admin?',icon:'warning',showCancelButton:true,confirmButtonText:'Delete',confirmButtonColor:'#dc3545'}).then(result=>{if(!result.isConfirmed)return;$.ajax({url:base+'/'+id,method:'POST',data:{_token:csrf,_method:'DELETE'}}).done(r=>{table.ajax.reload(null,false);if($('#followUpAdminId').val()==id)reset();Swal.fire('Deleted',r.message,'success');}).fail(xhr=>Swal.fire('Error',xhr.responseJSON?.message||'Unable to delete admin.','error'));});});
});
</script>
@endsection

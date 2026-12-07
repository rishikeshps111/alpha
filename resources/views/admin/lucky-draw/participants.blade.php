@extends('admin.layouts.app')
@section('title', 'Lucky Draw Participants')
@section('content')
<div class="pagetitle"><h1>Lucky Draw Participants</h1></div>
<section class="section dashboard section-top-padding"><div class="main-table-container">
    <div class="d-flex justify-content-between align-items-center mb-3"><div><strong>{{ $schedule->game->name }}</strong> &middot; {{ $schedule->draw_date->format('d-m-Y') }} {{ date('h:i A', strtotime($schedule->draw_time)) }}</div><a href="{{ route('admin.lucky-draw.index') }}" class="btn btn-secondary">Back</a></div>
    @if (in_array($schedule->status, ['completed', 'closed_no_winner'], true))
        <div class="alert {{ $schedule->winner ? 'alert-success' : 'alert-secondary' }} mb-3">
            <strong>Winner Details</strong>
            @if ($schedule->winner)
                <div class="mt-2"><strong>Name:</strong> {{ $schedule->winner->user?->name ?? 'Unknown user' }}</div>
                <div><strong>Distributor ID:</strong> {{ $schedule->winner->user?->distributor_id ?? 'N/A' }}</div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <a class="btn btn-primary btn-sm" href="{{ route('admin.lucky-draw.participants.file', [$schedule, $schedule->winner]) }}" target="_blank" rel="noopener"><i class="fa-solid fa-eye me-1"></i>View uploaded file</a>
                    <a class="btn btn-success btn-sm" href="{{ route('admin.lucky-draw.participants.file', [$schedule, $schedule->winner, 'download' => 1]) }}"><i class="fa-solid fa-download me-1"></i>Download uploaded file</a>
                </div>
            @else
                <div class="mt-2">No winner</div>
            @endif
        </div>
    @endif
    <div class="row mb-3"><div class="col-md-4 o-f-inp"><label for="participantStatusFilter">Filter by Status</label><select id="participantStatusFilter" class="form-select"><option value="">All statuses</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option></select></div></div>
    <div class="table-container"><div class="table-over"><table id="participantsTable" class="align-middle mb-0 table tble-cstm nowrap-th w-100"><thead><tr><th>SL NO</th><th>User Name</th><th>Uploaded File</th><th>Status</th><th>Action</th></tr></thead></table></div></div>
</div></section>
@endsection
@section('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script><script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script><script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script><script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function(){
    $('#participantStatusFilter').select2({width:'100%'});
    const base=@json(route('admin.lucky-draw.participants', $schedule)),csrf=@json(csrf_token());
    const table=$('#participantsTable').DataTable({processing:true,serverSide:true,ajax:{url:base,data:d=>{d.status=$('#participantStatusFilter').val();}},order:[[0,'asc']],columnDefs:[{targets:[0,4],className:'text-center'}],columns:[
        {data:'DT_RowIndex',orderable:false,searchable:false},{data:'user_name',name:'user.name',orderable:false},{data:'uploaded_file',orderable:false,searchable:false},{data:'status',name:'status'},{data:'action',orderable:false,searchable:false}
    ]});
    $('#participantStatusFilter').on('change',()=>table.ajax.reload());
    $('#participantsTable').on('click','.participant-review',function(){const id=$(this).data('id'),status=$(this).data('status');Swal.fire({title:status==='approved'?'Approve participant?':'Reject participant?',icon:'question',showCancelButton:true,confirmButtonText:status==='approved'?'Approve':'Reject'}).then(result=>{if(!result.isConfirmed)return;$.ajax({url:base+'/'+id,method:'POST',data:{_token:csrf,_method:'PATCH',status:status}}).done(r=>{table.ajax.reload(null,false);Swal.fire('Success',r.message,'success');}).fail(xhr=>Swal.fire('Error',xhr.responseJSON?.message||'Unable to review participant.','error'));});});
    $('#participantsTable').on('click','.participant-delete',function(){const id=$(this).data('id');Swal.fire({title:'Delete participant?',text:'This removes the participant from this Lucky Draw.',icon:'warning',showCancelButton:true,confirmButtonText:'Delete',confirmButtonColor:'#dc3545'}).then(result=>{if(!result.isConfirmed)return;$.ajax({url:base+'/'+id,method:'POST',data:{_token:csrf,_method:'DELETE'}}).done(r=>{table.ajax.reload(null,false);Swal.fire('Deleted',r.message,'success');}).fail(xhr=>Swal.fire('Error',xhr.responseJSON?.message||'Unable to delete participant.','error'));});});
});
</script>
@endsection

@extends('admin.layouts.app')
@section('title', 'File Upload')
@section('content')
<div class="pagetitle"><h1>File Upload</h1></div>
<section class="section dashboard section-top-padding">
    <div class="main-table-container mb-3">
        <div class="tb-title"><div><h5>File Upload</h5><small>Upload and manage documents</small></div></div>
        <form id="followUpFileForm" class="row align-items-end o-f-inp" enctype="multipart/form-data">
            <div class="col-lg-4 mb-3"><label for="followUpFile">Choose File</label><input id="followUpFile" name="file" type="file" class="form-control shadow-none" required></div>
            <div class="col-lg-4 mb-3"><label for="followUpFileDate">Date</label><input id="followUpFileDate" name="file_date" type="date" class="form-control shadow-none" value="{{ now('Asia/Kolkata')->toDateString() }}" required></div>
            <div class="col-lg-4 mb-3"><label for="followUpFileTitle">Title</label><input id="followUpFileTitle" name="title" type="text" class="form-control shadow-none" maxlength="255" placeholder="Enter File Title" required></div>
            <div id="followUpFileErrors" class="col-12 text-danger small mb-2"></div>
            <div class="col-12 text-end"><button id="uploadFollowUpFile" type="submit" class="add-btn"><i class="fa-solid fa-upload me-1"></i>Upload File</button></div>
        </form>
    </div>
    <div class="main-table-container">
        <div class="tb-title"><div><h5>Uploaded Files</h5><small>Manage uploaded documents</small></div></div>
        <div class="table-container"><div class="table-over"><table id="followUpFilesTable" class="align-middle mb-0 table tble-cstm nowrap-th w-100">
            <thead><tr><th class="text-center">SL No</th><th>File</th><th>Date</th><th>Title</th><th class="text-center">Action</th></tr></thead>
        </table></div></div>
    </div>
</section>
<div class="modal fade" id="followUpPdfModal" tabindex="-1" aria-labelledby="followUpPdfTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="followUpPdfTitle">Document Preview</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><iframe id="followUpPdfFrame" src="about:blank" title="Document Preview" class="w-100" style="height:70vh;border:0"></iframe></div>
        <div class="modal-footer"><a id="followUpPdfDownload" href="#" class="btn btn-primary"><i class="fa-solid fa-download me-1"></i>Download PDF</a><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button></div>
    </div></div>
</div>
@endsection
@section('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.11/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function(){
    const base=@json(route('admin.follow-up.files.index')),csrf=@json(csrf_token());
    const preview=new bootstrap.Modal(document.getElementById('followUpPdfModal'));
    const table=$('#followUpFilesTable').DataTable({processing:true,serverSide:true,ajax:base,order:[[5,'desc'],[6,'desc']],columnDefs:[{targets:[0,4],className:'text-center'}],columns:[
        {data:'DT_RowIndex',orderable:false,searchable:false},{data:'file_name',orderable:false},{data:'file_date',name:'file_date'},{data:'title',name:'title'},{data:'action',orderable:false,searchable:false},
        {data:'created_at',name:'created_at',visible:false,searchable:false},{data:'id',name:'id',visible:false,searchable:false}
    ]});
    $('#followUpFileForm').on('submit',function(e){e.preventDefault();const form=this,data=new FormData(form);data.append('_token',csrf);$('#uploadFollowUpFile').prop('disabled',true);$.ajax({url:base,method:'POST',data,processData:false,contentType:false}).done(r=>{form.reset();table.ajax.reload(null,false);$('#followUpFileErrors').empty();Swal.fire('Success',r.message,'success');}).fail(xhr=>$('#followUpFileErrors').text(Object.values(xhr.responseJSON?.errors||{}).flat().join(' ')||xhr.responseJSON?.message||'Unable to upload file.')).always(()=>$('#uploadFollowUpFile').prop('disabled',false));});
    $('#followUpFilesTable').on('click','.follow-up-file-view',function(e){if($(this).data('pdf')!=1)return;e.preventDefault();$('#followUpPdfTitle').text($(this).data('name'));$('#followUpPdfFrame').attr('src',this.href);$('#followUpPdfDownload').attr('href',this.href+'?download=1');preview.show();});
    $('#followUpPdfModal').on('hidden.bs.modal',()=>$('#followUpPdfFrame').attr('src','about:blank'));
    $('#followUpFilesTable').on('click','.follow-up-file-delete',function(){const id=$(this).data('id');Swal.fire({title:'Delete file?',text:'This also removes the uploaded document.',icon:'warning',showCancelButton:true,confirmButtonText:'Delete',confirmButtonColor:'#dc3545'}).then(result=>{if(!result.isConfirmed)return;$.ajax({url:base+'/'+id,method:'POST',data:{_token:csrf,_method:'DELETE'}}).done(r=>{table.ajax.reload(null,false);Swal.fire('Deleted',r.message,'success');}).fail(xhr=>Swal.fire('Error',xhr.responseJSON?.message||'Unable to delete file.','error'));});});
});
</script>
@endsection

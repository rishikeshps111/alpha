@extends('admin.layouts.app')
@section('title', 'Manage Passcode')
@section('content')
<div class="pagetitle"><h1>Manage Passcode</h1></div>
<section class="section dashboard section-top-padding"><div class="main-table-container">
    <div class="tb-title"><div><h5>Manage Passcode</h5><small>Auto generated daily at 4:00 AM IST. You can edit and save it any time; the next daily generation will replace it.</small></div></div>
    <form id="followUpPasscodeForm" class="row align-items-end o-f-inp">
        <div class="col-md-6 mb-3"><label for="sharedFollowUpPasscode">Passcode</label><input id="sharedFollowUpPasscode" type="text" class="form-control shadow-none" maxlength="255" value="{{ $passcode }}" required></div>
        <div id="followUpPasscodeErrors" class="col-12 text-danger small mb-2"></div>
        <div class="col-12"><button id="saveSharedFollowUpPasscode" type="submit" class="add-btn">Save Passcode</button></div>
    </form>
</div></section>
@endsection
@section('scripts')
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script>
$(function(){
    $('#followUpPasscodeForm').on('submit',function(e){e.preventDefault();$('#saveSharedFollowUpPasscode').prop('disabled',true);$.ajax({url:@json(route('admin.follow-up.passcode.update')),method:'POST',data:{_token:@json(csrf_token()),_method:'PUT',passcode:$('#sharedFollowUpPasscode').val()}}).done(r=>{$('#followUpPasscodeErrors').empty();Swal.fire('Success',r.message,'success');}).fail(xhr=>$('#followUpPasscodeErrors').text(Object.values(xhr.responseJSON?.errors||{}).flat().join(' ')||xhr.responseJSON?.message||'Unable to save passcode.')).always(()=>$('#saveSharedFollowUpPasscode').prop('disabled',false));});
});
</script>
@endsection

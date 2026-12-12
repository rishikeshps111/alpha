@extends('follow-up.hr.layout')
@section('title', 'Edit')
@section('content')
<div class="col-lg-12 mb-3"><div class="main-table-container">
    <form method="POST" action="{{ route('follow-up.hr.edit.update') }}" class="row">
        @csrf
        @method('PUT')
        <div class="col-lg-3 mb-3 o-f-inp">
            <label for="superGroupLink">Super Group link</label>
            <input id="superGroupLink" name="super_group_link" type="url" class="form-control shadow-none" placeholder="Enter Super Group Link" value="{{ old('super_group_link', $hr->super_group_link) }}">
        </div>
        <div class="col-lg-3 mb-3 o-f-inp">
            <label for="gradeGroupLink">Grade | Group Link</label>
            <input id="gradeGroupLink" name="grade_group_link" type="url" class="form-control shadow-none" placeholder="Enter Grade | Group Link" value="{{ old('grade_group_link', $hr->grade_group_link) }}">
        </div>
        <div class="col-lg-3 mb-3 o-f-inp">
            <label for="prGroupLink">PR Group Link</label>
            <input id="prGroupLink" name="pr_group_link" type="url" class="form-control shadow-none" placeholder="Enter PR Group Link" value="{{ old('pr_group_link', $hr->pr_group_link) }}">
        </div>
        <div class="col-lg-3 mb-3 o-f-inp">
            <label for="primeMeetingLink">Prime Meeting Link</label>
            <input id="primeMeetingLink" name="prime_meeting_link" type="url" class="form-control shadow-none" placeholder="Enter Prime Meeting Link" value="{{ old('prime_meeting_link', $hr->prime_meeting_link) }}">
        </div>
        <div class="col-lg-12 text-end"><button type="submit" class="add-btn">Submit</button></div>
    </form>
</div></div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const saved = @json(session('success'));
    const error = @json($errors->first());
    if (saved) Swal.fire({title: 'Success', text: saved, icon: 'success'});
    if (error) Swal.fire({title: 'Error', text: error, icon: 'error'});
</script>
@endpush

@extends('admin.layouts.app')
@section('content')
<a class="btn btn-primary mb-3" href="{{ route('admin.content-categories.index') }}">Manage Categories</a>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<h5>Edit Content</h5>

<div class="main-table-container">
    @if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
    <form action="{{ route('admin.content.update',$content->id) }}" method="POST" class="row o-f-inp" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="mb-3 col-lg-4">
            <label>Title <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" value="{{ $content->title }}">
            @error('title') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-4">
            <label>Type <span class="text-danger">*</span></label>
                 <select name="type" id="content_type" class="form-select" required>
                    <option value="">Select Type</option>
                    <option value="video" {{ $content->type == 'video' ? 'selected' : '' }}>Video</option>
                    <option value="document" {{ $content->type == 'document' ? 'selected' : '' }}>Document</option>
                    <option value="link" {{ $content->type == 'link' ? 'selected' : '' }}>Link</option>
                </select>
           
            @error('type') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3" id="category_div">
            <label>Category</label>
            <select name="category" class="form-select">
                <option value="">Select Category</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ $content->category == $cat ? 'selected' : '' }}>
                        {{ $cat }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3 d-none" id="video_type_div">
            <label>Video Type <span class="text-danger">*</span></label>
            <select name="video_type" id="video_type" class="form-select">
                <option value="">Select</option>
                <option value="upload" {{ $content->video_type == 'upload' ? 'selected' : '' }}>Upload</option>
                <option value="url" {{ $content->video_type == 'url' ? 'selected' : '' }}>URL</option>
            </select>
        </div>

        <!-- Upload Video -->
        <div class="mb-3 d-none" id="video_upload_div">
            <label>Upload Video  <i class="fa fa-info-circle text-primary ms-2" data-bs-toggle="tooltip"
                title="Upload MP4 video. Max size 50MB"></i><span class="text-danger">*</span></label>
            <input type="file" name="video_file" class="form-control">

            @if($content->video_url && str_contains($content->video_url, 'uploads/videos'))
                <p class="mt-2">
                    Current Video: 
                    <a href="{{ asset($content->video_url) }}" target="_blank">View</a>
                </p>
            @endif
        </div>

        <!-- Video URL -->
        <div class="mb-3 d-none" id="video_url_div">
            <label>Video URL  <i class="fa fa-info-circle text-primary ms-2" data-bs-toggle="tooltip"
                title="Paste YouTube or Vimeo video link (e.g. https://youtube.com/...)"></i> <span class="text-danger">*</span></label>
            <input type="text" name="video_url" value="{{ $content->video_url }}" class="form-control">
        </div>

        <!-- File Upload -->
        <div class="mb-3 d-none" id="file_div">
            <label>Upload PDF <span class="text-danger">*</span></label>
            <input type="file" name="file" class="form-control">
            @if($content->file)
                <p class="mt-2">
                    Current File: 
                    <a href="{{ asset($content->file) }}" target="_blank">View PDF</a>
                </p>
            @endif
        </div>

        <!-- Link -->
        <div class="mb-3 d-none" id="link_div">
            <label>URL <span class="text-danger">*</span></label>
            <input type="text" name="link" value="{{ $content->link }}" class="form-control">
        </div>

        <div class="mb-3 d-none" id="passcode_div">
            <label>Passcode</label>
            <input type="text" name="passcode" value="{{ old('passcode', $content->passcode) }}" class="form-control">
        </div>

         <div class="mb-3" id="desc_div">
            <label>Description</label>
            <textarea name="description" class="form-control">{{ $content->description }}</textarea>
        </div>

        <!-- Assign Role -->
        <!-- <div class="mb-3 d-none" id="role_div">
            <label>Assign Role</label>
            <select name="assign_role[]" class="form-control" multiple>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}"
                        {{ in_array($role->id, $content->assign_role ?? []) ? 'selected' : '' }}>
                        {{ $role->name }}
                    </option>
                @endforeach
            </select>
        </div> -->



        <div class="col-lg-12">
            <button type="submit" class="submit-btn">Save</button>
        </div>
    </form>
</div>
@endsection
@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {

    // Initialize Select2
    $('.select2').select2({
        placeholder: "Select Role",
        allowClear: true,
        width: '100%'
    });

});
</script>
<script>
$(document).ready(function(){
$('[data-bs-toggle="tooltip"]').tooltip();
    function toggleFields(type){

        $('#video_type_div, #video_upload_div, #video_url_div, #file_div, #link_div, #passcode_div').addClass('d-none');

        if(type === 'video'){
            $('#video_type_div').removeClass('d-none');
            $('#passcode_div').removeClass('d-none');
            toggleVideoType($('#video_type').val());
        }

        if(type === 'document'){
            $('#file_div').removeClass('d-none');
        }

        if(type === 'link'){
            $('#link_div').removeClass('d-none');
            $('#passcode_div').removeClass('d-none');
        }
    }

    function toggleVideoType(vtype){

        $('#video_upload_div, #video_url_div').addClass('d-none');

        if(vtype === 'upload'){
            $('#video_upload_div').removeClass('d-none');
        }

        if(vtype === 'url'){
            $('#video_url_div').removeClass('d-none');
        }
    }

    // Change type
    $('#content_type').change(function(){
        toggleFields($(this).val());
    });

    // Change video type
    $('#video_type').change(function(){
        toggleVideoType($(this).val());
    });

    // Load on page
    toggleFields($('#content_type').val());

});
</script>

@endsection

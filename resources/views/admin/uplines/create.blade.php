@extends('admin.layouts.app')

@section('content')
    <h5>Add UpLine</h5>

    <div class="main-table-container">
        <form action="{{ route('admin.uplines.store') }}" method="POST" enctype="multipart/form-data" class="row o-f-inp">
            @csrf

            <div class="mb-3 col-lg-4">
                <label>UpLine Name <span class="text-danger">*</span></label>
                 <input type="text" name="name" class="form-control shadow-none" value="{{ old('name') }}">
                @error('name') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

             <div class="col-md-12 mb-3">
                <label>Description</label>
                <textarea name="description" class="form-control shadow-none">{{ old('description') }}</textarea>
            </div>           

           <div class="col-lg-12">
                <button type="submit" class="submit-btn">Save</button>
           </div>
        </form>
    </div>
@endsection
@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

@endsection



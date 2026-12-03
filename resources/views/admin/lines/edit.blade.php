@extends('admin.layouts.app')

@section('content')
    <h5>Edit Line</h5>

    <div class="main-table-container">
        <form action="{{ route('admin.lines.update', $line->id) }}" method="POST" enctype="multipart/form-data" class="row o-f-inp">
            @csrf
            @method('PUT')

            <div class="mb-3 col-lg-4">
                <label>Line Name <span class="text-danger">*</span></label>
                 <input type="text" name="line_name" class="form-control shadow-none" value="{{ old('line_name', $line->line_name) }}">
                @error('line_name') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

             <div class="col-md-12 mb-3">
                <label>Description</label>
                <textarea name="description" class="form-control shadow-none">{{ old('description', $line->description) }}</textarea>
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



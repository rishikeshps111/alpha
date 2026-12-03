@extends('admin.layouts.app')

@section('content')
    <h5>Edit Level</h5>

    <div class="main-table-container">
        <form action="{{ route('admin.levels.update', $level->id) }}" method="POST" enctype="multipart/form-data" class="row o-f-inp">
            @csrf
            @method('PUT')

            <div class="mb-3 col-lg-6">
                <label>Level Name <span class="text-danger">*</span></label>
                 <input type="text" name="level_name" class="form-control shadow-none" value="{{ old('level_name', $level->level_name) }}">
                @error('level_name') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-6">
                <label>Pecentage <span class="text-danger">*</span></label>
                <input type="number" step="0.01" name="percentage" class="form-control shadow-none" value="{{ old('percentage', $level->percentage) }}">
                
                @error('percentage') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

             <div class="col-md-12 mb-3">
                <label>Description</label>
                <textarea name="description" class="form-control shadow-none">{{ old('description', $level->description) }}</textarea>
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



@extends('admin.layouts.app')

@section('content')
<h5>Add Work Video</h5>

<div class="main-table-container">
    <form action="{{ route('admin.types.store') }}" method="POST" class="row o-f-inp">
        @csrf

        <div class="mb-3 col-lg-6">
            <label>Title</label>
            <input type="text" name="name" class="form-control" value="{{ old('name') }}">
            @error('name') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-6">
            <label>Type</label>
            <select name="type_id" class="form-select">
                @foreach($types as $type)
                <option value="{{$type->id}}">{{$type->name}}</option>
                @endforeach
            </select>
            @error('type_id') <small style="color:red;">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-6">
            <label>Link</label>
            <input type="text" name="link" class="form-control" value="{{ old('link') }}">
            @error('link') <small style="color:red;">{{ $message }}</small> @enderror
        </div>



        <div class="col-lg-12">
            <button type="submit" class="submit-btn">Save</button>
        </div>
    </form>
</div>
@endsection
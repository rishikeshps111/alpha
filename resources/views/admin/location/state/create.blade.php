@extends('admin.layouts.app')

@section('content')
    <h5>Add State</h5>

    <div class="main-table-container">
        <form action="{{ route('admin.states.store') }}" method="POST" class="row o-f-inp">
            @csrf

            <div class="mb-3 col-lg-6">
                <label>Country</label>
                <select name="country_id" class="form-control shadow-none">
                    <option value="">--Select--</option>
                    @foreach($country as $count)
                    <option value="{{$count->id}}">{{$count->name}}</option>
                    @endforeach
                </select>
                @error('country_id') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-6">
                <label>State</label>
                <input type="text" name="name" class="form-control shadow-none" value="{{ old('name') }}">
                @error('name') <small style="color:red;">{{ $message }}</small> @enderror
            </div>
                        
            <div class="mb-3 col-lg-4">
                <label class="form-label d-block">Status</label>

                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" id="status_active" value="Active"
                        {{ old('status', 'Active') == 'Active' ? 'checked' : '' }}>
                    <label class="form-check-label" for="status_active">Active</label>
                </div>

                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" id="status_inactive" value="Inactive"
                        {{ old('status') == 'Inactive' ? 'checked' : '' }}>
                    <label class="form-check-label" for="status_inactive">Inactive</label>
                </div>

                @error('status')
                    <small style="color:red;">{{ $message }}</small>
                @enderror
            </div>

            
           <div class="col-lg-12">
                <button type="submit" class="submit-btn">Save</button>
           </div>
        </form>
    </div>
@endsection
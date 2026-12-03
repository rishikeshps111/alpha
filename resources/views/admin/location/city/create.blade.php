@extends('admin.layouts.app')

@section('content')
    <h5>Add District</h5>

    <div class="main-table-container">
        <form action="{{ route('admin.city.store') }}" method="POST" enctype="multipart/form-data" class="row o-f-inp">
            @csrf

            <div class="mb-3 col-lg-3">
                <label>Country</label>
                <select name="country_id" id="country_id" class="form-select shadow-none">
                    <option value="">--Select--</option>
                    @foreach($country as $count)
                    <option value="{{$count->id}}">{{$count->name}}</option>
                    @endforeach
                </select>
                @error('country_id') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-3">
                <label>State</label>
                <select name="state_id"  id="state_id" class="form-select shadow-none">
                    <option value="">--Select--</option>
                </select>
                @error('state_id') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-3">
                <label>District</label>
                <input type="text" name="name" class="form-control shadow-none" value="{{ old('name') }}">
                @error('name') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-3 file-input">
                <label>District Image</label>
                <input type="file" name="image" class="form-control shadow-none">
                @error('image') <small style="color:red;">{{ $message }}</small> @enderror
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
@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){
    $('#country_id').on('change', function() {
        var countryID = $(this).val();
        if(countryID) {
            $.ajax({
                url: "{{ url('admin/get-states') }}/" + countryID,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    $('#state_id').empty();
                    $('#state_id').append('<option value="">--Select--</option>');
                    $.each(data, function(key, value){
                        $('#state_id').append('<option value="'+ value.id +'">'+ value.name +'</option>');
                    });
                }
            });
        } else {
            $('#state_id').empty();
            $('#state_id').append('<option value="">--Select--</option>');
        }
    });
});
</script>
@endsection



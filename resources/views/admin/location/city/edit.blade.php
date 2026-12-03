@extends('admin.layouts.app')

@section('content')
    <h5>Edit District</h5>

    <div class="main-table-container">
        <form action="{{ route('admin.city.update',$city->id) }}" method="POST" enctype="multipart/form-data" class="row o-f-inp">
            @csrf

            <div class="mb-3 col-lg-3">
                <label>Country</label>
                <select name="country_id" id="country_id" class="form-select shadow-none">
                    <option value="">--Select--</option>
                    @foreach($country as $count)
                    <option value="{{$count->id}}" {{ old('country_id', $city->country_id ?? '') == $count->id ? 'selected' : '' }}>{{$count->name}}</option>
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
                <input type="text" name="name" class="form-control shadow-none" value="{{ old('name',$city->name) }}">
                @error('name') <small style="color:red;">{{ $message }}</small> @enderror
            </div>

            <div class="mb-3 col-lg-3 file-input">
                <label>District Image</label>
                <input type="file" name="image" class="form-control shadow-none">
                @if($city->image)
                    <img src="{{asset($city->image)}}"/>
                @endif
                @error('image') <small style="color:red;">{{ $message }}</small> @enderror
            </div>
                        
            <div class="mb-3 col-lg-4">
                <label class="form-label d-block">Status</label>

                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" id="status_active" value="Active"
                        {{ old('status',$city->status) == 'Active' ? 'checked' : '' }}>
                    <label class="form-check-label" for="status_active">Active</label>
                </div>

                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" id="status_inactive" value="Inactive"
                        {{ old('status',$city->status) == 'Inactive' ? 'checked' : '' }}>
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
$(document).ready(function () {

    let oldCountry = "{{ old('country_id', $city->country_id ?? '') }}"; // country_id
    let oldState   = "{{ old('state_id', $city->state_id ?? '') }}";     

    // ✅ Load states if editing
    if (oldCountry) {
        loadStates(oldCountry, oldState);
    }

    // ✅ Country change
    $("#country_id").change(function () {
        let country_id = $(this).val();
        loadStates(country_id, null);
    });

    function loadStates(country_id, selectedState = null) {

        $("#state_id").html('<option value="">--Select--</option>');

        if(country_id) {
            $.ajax({
                url: "{{ url('admin/get-states') }}/" + country_id,
                type: "GET",
                success: function (data) {
                    $.each(data, function (key, value) {
                        let selected = (value.id == selectedState) ? 'selected' : '';
                        $("#state_id").append(
                            `<option value="${value.id}" ${selected}>${value.name}</option>`
                        );
                    });
                }
            });
        }
    }
});
</script>
@endsection



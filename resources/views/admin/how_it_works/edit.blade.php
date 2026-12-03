@extends('admin.layouts.app')
@section('content')

<h5>Add How It Work</h5>
<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{route('admin.how_it_works.update',$howItWork->id)}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">Title<span class="text-danger">*</span>@error('title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="title" value="{{old('title',$howItWork->title)}}" />
                        </div>
                        <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">Step Number<span class="text-danger">*</span>@error('step_number') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="number" class="form-control shadow-none" name="step_number" value="{{old('title',$howItWork->step_number)}}" />
                        </div>
                         <div class="col-lg-4 mb-3 o-f-inp file-input">
                            <label for="">Image<span class="text-danger">*</span>@error('step_number') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="file" class="form-control shadow-none" name="image" />
                            @if($howItWork->image)
                                <img src="{{asset($howItWork->image)}}"/>
                            @endif
                        </div>
                        <div class="col-lg-12 mb-3 o-f-inp ">
                            <label for="">Description @error('description') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <textarea class="form-control shadow-none" name="description">{{old('description',$howItWork->description)}}</textarea>
                        </div>
                                               
                        <div class="col-lg-12">
                            <button type="submit" class="submit-btn">Submit</button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>





</section>


@endsection

@section('scripts')

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.ckeditor.com/4.21.0/standard/ckeditor.js"></script>
<script>
    CKEDITOR.replace('question');
    CKEDITOR.replace('answer');
</script>

<script>
$(document).ready(function () {

    // Load Countries
    $.get("https://countriesnow.space/api/v0.1/countries/positions", function (data) {
        let countries = data.data;

        $.each(countries, function (key, value) {

            // Set India as selected
            let selected = value.name === "India" ? "selected" : "";

            $("#country").append(
                `<option value="${value.name}" ${selected}>${value.name}</option>`
            );
        });

        // Trigger change after loading countries
        $("#country").trigger("change");
    });

    // On Country Change → Load States
    $("#country").change(function () {
        let country = $(this).val();

        $("#state").html('<option value="">--- Select ---</option>');
        $("#city").html('<option value="">--- Select ---</option>');

        $.ajax({
            url: "https://countriesnow.space/api/v0.1/countries/states",
            method: "POST",
            contentType: "application/json",
            data: JSON.stringify({ country: country }),
            success: function (response) {
                $.each(response.data.states, function (key, value) {
                    $("#state").append(`<option value="${value.name}">${value.name}</option>`);
                });
            }
        });
    });

    // On State Change → Load Cities
    $("#state").change(function () {
        let country = $("#country").val();
        let state = $(this).val();

        $("#city").html('<option value="">--- Select ---</option>');

        $.ajax({
            url: "https://countriesnow.space/api/v0.1/countries/state/cities",
            method: "POST",
            contentType: "application/json",
            data: JSON.stringify({
                country: country,
                state: state
            }),
            success: function (response) {
                $.each(response.data, function (key, value) {
                    $("#city").append(`<option value="${value}">${value}</option>`);
                });
            }
        });
    });

});
</script>

@endsection
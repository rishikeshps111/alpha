@extends('frontend.layouts.app')
@section('content')
<section class="section-padding bg-light-cs-2">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title job-search-title">

                        <h3>Get hired in most high rated companies.</h3>
                    </div>
                </div>

            </div>
        </div>
    </section>
    <section class="section-padding">
        <div class="container">
            <div class="row">
                <div class="col-lg-3">
                    <div class="filters-job-left">
                        <h3><i class="fa-solid fa-filter"></i> Filters</h3>
                        <div class="filter-field">
                            <div class="mb-3-cs">
                                <input type="text" class="form-control shadow-none" placeholder="Search Keywords">
                            </div>
                            <div class="mb-3-cs">
                                <label for="">Country</label>
                                <select name="country" id="country" class="form-select shadow-none">
                                    <option value="">---Select---</option>
                                    @foreach($country as $count)
                                    <option value="{{$count->id}}">{{$count->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3-cs">
                                <label for="">State</label>
                                <select name="state" id="state" class="form-select shadow-none">
                                    <option value="">---Select---</option>
                                </select>
                            </div>
                            <div class="mb-3-cs">
                                <label for="">City</label>
                                <select name="city" id="city" class="form-select shadow-none">
                                    <option value="">---Select---</option>
                                </select>
                            </div>

                        </div>
                        {{--<div class="filter-box-inner">
                            <h6 style="margin: 10px 0; font-size: 16px;">Industry</h6>
                            <ul>
                                <li>
                                    <input type="checkbox" id="check1">
                                    <label for="check1">Advertising/PR</label>

                                </li>
                                <li>
                                    <input type="checkbox" id="check2">
                                    <label for="check2">AutoMobile</label>

                                </li>

                                <li>
                                    <input type="checkbox" id="check3">
                                    <label for="check3">Banking/Financial Services</label>

                                </li>
                                <li>
                                    <input type="checkbox" id="check4">
                                    <label for="check4"> Courier/Logistics</label>

                                </li>
                                <li>
                                    <input type="checkbox" id="check4">
                                    <label for="check4">Education/Training</label>

                                </li>
                                <li>
                                    <input type="checkbox" id="check5">
                                    <label for="check5">Electronics</label>

                                </li>
                                <li>
                                    <input type="checkbox" id="check6">
                                    <label for="check6">Fashion</label>

                                </li>
                                <li>
                                    <input type="checkbox" id="check7">
                                    <label for="check7">Health & Fitness</label>

                                </li>


                            </ul>
                        </div> --}}
                        <a href="#!" class="job-search">Search Companies</a>
                    </div>
                </div>
                <div class="col-lg-9">
                    <div class="jobs-main-right">
                        <h3>{{$company->count()}} Employers Found <span>Showing Companies : 1 - 15 Total 15</span></h3>

                        <div class="row">
                            @foreach($company as $com)
                            <div class="col-lg-4 col-md-6 mb-3-cs">
                                <div class="job-company-box">
                                    <img src="{{asset($com->company_logo)}}" alt="">
                                    <h3>{{$com->company_name}}</h3>
                                    <p>{{$com->cities->name ?? ''}}</p>
                                    <a href="{{route('company_detail',$com->id)}}">{{ $com->jobs_count }} Open Jobs</a>
                                </div>
                            </div>
                            @endforeach
                            
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>



<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){

    // ✅ Fetch States
    $("#country").change(function () {
        let country_id = $(this).val();

        $("#state").html('<option value="">---Select---</option>');
        $("#city").html('<option value="">---Select---</option>');

        if(country_id){
            $.ajax({
                url: "{{ url('/get-states') }}/" + country_id,
                type: "GET",
                success: function (data) {
                    $.each(data, function (key, value) {
                        $("#state").append(`<option value="${value.id}">${value.name}</option>`);
                    });
                }
            });
        }

        fetchCompanies();
    });

    // ✅ Fetch Cities
    $("#state").change(function () {
        let state_id = $(this).val();

        $("#city").html('<option value="">---Select---</option>');

        if(state_id){
            $.ajax({
                url: "{{ url('/get-cities') }}/" + state_id,
                type: "GET",
                success: function (data) {
                    $.each(data, function (key, value) {
                        $("#city").append(`<option value="${value.id}">${value.name}</option>`);
                    });
                }
            });
        }

        fetchCompanies();
    });

    // ✅ City change
    $("#city").change(function () {
        fetchCompanies();
    });

    // ✅ Keyword search
    $("input[type='text']").keyup(function () {
        fetchCompanies();
    });

    // ✅ Main AJAX function
    function fetchCompanies(){
        let data = {
            keyword: $("input[type='text']").val(),
            country: $("#country").val(),
            state: $("#state").val(),
            city: $("#city").val(),
        };

        $.ajax({
            url: "{{ route('companies') }}",
            type: "GET",
            data: data,
            success: function(res){
               $('.jobs-main-right').html(res);
            }
        });
    }

});
</script>

@endsection
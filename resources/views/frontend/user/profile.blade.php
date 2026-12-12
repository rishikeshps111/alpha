@extends('frontend.layouts.app')
@section('content')

 <section class="section-padding border-top">
        <div class="container">
            <div class="row">
                <div class="col-lg-3">
                    <button type="button" class="user-sidebar-open" onclick="openNav()"><i
                            class="fa-solid fa-bars-staggered"></i></button>

                    <div class="user-dashboard-sidebar user-side-mob userLeftSidebar" id="userLeftSidebar">
                        <button type="button" class="user-sidebar-close" onclick="openNav()"><i
                                class="fa-solid fa-xmark"></i></button>
                        <ul>
                            <li><a href="{{route('account')}}" class="active"><i class="fa-solid fa-user"></i> Profile</a></li>
                            <li><a href="{{route('build_resume')}}"><i class="fa-solid fa-file"></i>Upload Resume</a></li>
                            <li><a href="{{ route('download_default_cv') }}"><i class="fa-solid fa-file-arrow-down"></i>Download CV</a></li>
                            <li><a href="{{route('public_profile',auth()->user()->id)}}"><i class="fa-solid fa-eye"></i>View Public Profile</a></li>
                            <li><a href="{{route('my-job_application')}}"><i class="fa-solid fa-suitcase"></i>My Job Applications</a></li>
                            <li><a href="{{route('my-favourite.jobs')}}"><i class="fa-solid fa-heart"></i>My Favourite Jobs</a></li>
                            <!-- <li><a href="job-alert.html"><i class="fa-solid fa-circle-exclamation"></i>My Job Alerts</a></li> -->
                            <li><a href="#!" data-bs-toggle="modal" data-bs-target="#logout"><i
                                        class="fa-solid fa-right-from-bracket"></i>Logout</a></li>
                        </ul>
                    </div>
                    
                </div>
                <div class="col-lg-9">
                    <div class="profile-baner">
                         @if($user->banner_image)
                            <img src="{{ asset($user->banner_image) }}" alt="">
                        @else
                        <img src="{{asset('front_assets/images/banner/1.jpg')}}" alt="">
                        @endif
                        

                    </div>
                  <div class="profile-baner-bottom">
                      <div class="profile-preview">
                         @if($user->profile_image)
                            <img src="{{ asset($user->profile_image) }}" alt="">
                        @else
                        <img src="{{ asset('front_assets/images/user.png') }}" alt="">
                        @endif
                        <div>
                            <h3>{{$user->first_name}} {{$user->last_name}}</h3>
                            <p><i class="fa-solid fa-location-dot"></i> {{$user->cities->name ?? ''}}, {{$user->states->name ?? ''}}</p>
                            <p><i class="fa-solid fa-phone"></i>{{$user->phone}}</p>
                            <p><i class="fa-solid fa-envelope"></i>{{$user->email}}</p>
                        </div>
                    </div>
                    <div class="user-dashboard-sidebar open-to-work">
                        <h3>Open to Work</h3>
                        <label class="switch">
                            <input type="checkbox" id="openToWork" {{ $user->open_to_work ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                  </div>
                    <div class="profile-container mt--20">
                        <h3 class="title-profile">Edit Profile</h3>
                        @if(session('success'))
                            <div class="alert alert-success alert-dismissible fade show">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        <form action="{{route('profile.update')}}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="row">
                                <div class="col-lg-4 mb-3">
                                    <div class=" profile-field">
                                        <label for="name">First Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control shadow-none" name="first_name"
                                            placeholder="Enter Your Name" value="{{$user->first_name}}">
                                    </div>
                                </div>
                                <div class="col-lg-4 mb-3">
                                    <div class=" profile-field">
                                        <label for="name">Last Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control shadow-none" name="last_name"
                                            placeholder="Enter Your Name" value="{{$user->last_name}}">
                                    </div>
                                </div>
                                <div class="col-lg-4 mb-3">
                                    <div class=" profile-field">
                                        <label for="name">Nick Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control shadow-none" name="nickname"
                                            placeholder="Enter Your Name" value="{{$user->nickname}}">
                                    </div>
                                </div>
                                <div class="col-lg-4  mb-3">
                                    <div class=" profile-field">
                                        <label>Gender <span class="text-danger">*</span></label>
                                        <select name="gender" id="gender" class="form-select shadow-none">
                                            <option value="">---Select---</option>
                                           @foreach($genders as $gender)
                                            <option value="{{$gender->id}}" {{ old('gender', $user->gender ?? '') == $gender->id ? 'selected' : '' }} >{{$gender->name}}</option>
                                            @endforeach

                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-4  mb-3">
                                    <div class=" profile-field">
                                        <label>Marital Status <span class="text-danger">*</span></label>
                                        <select name="marital_status" id="marital_status" class="form-select shadow-none">
                                            <option value="">---Select---</option>
                                             @foreach($marital as $mart)
                                                <option value="{{$mart->id}}" {{ old('marital_status', $user->marital_status ?? '') == $mart->id ? 'selected' : '' }}>{{$mart->name}}</option>
                                                @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-lg-4  mb-3">
                                    <div class=" profile-field">
                                        <label for="Email">E-mail <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control shadow-none" name="email"
                                            placeholder="Enter Your Email" value="{{$user->email}}">
                                    </div>
                                </div>
                                <div class="col-lg-6  mb-3">
                                    <div class=" profile-field">
                                        <label>Phone Number <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control shadow-none" name="phone" value="{{$user->phone}}">
                                    </div>
                                </div>
                                <div class="col-lg-6  mb-3">
                                    <div class=" profile-field">
                                        <label>Alternative Phone Number <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control shadow-none" name="mobile_no" value="{{old('mobile_no',$user->mobile_no)}}"> 
                                    </div>
                                </div>
                                <div class="col-lg-6  mb-3">
                                    <div class=" profile-field">
                                        <label>Nationality <span class="text-danger">*</span></label>
                                        <select name="nationality" id="nationality" class="form-select shadow-none">
                                            <option value="">---Select---</option>
                                            @foreach($country as $count)
                                            <option value="{{$count->id}}" {{ old('nationality', $user->nationality ?? '') == $count->id ? 'selected' : '' }}>{{$count->nationality}}</option>
                                            @endforeach

                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-6  mb-3">
                                    <div class=" profile-field">
                                        <label>Date of birth <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control shadow-none" name="dob" value="{{old('dob',$user->dob)}}">
                                    </div>
                                </div>
                                <div class="col-lg-4  mb-3">
                                    <div class=" profile-field">
                                        <label>Country <span class="text-danger">*</span></label>
                                        <select name="country" id="country" class="form-select shadow-none">
                                            <option value="">---Select---</option>
                                            @foreach($country as $count)
                                            <option value="{{$count->id}}" {{ old('country', $user->country ?? '') == $count->id ? 'selected' : '' }}>{{$count->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-4  mb-3">
                                    <div class=" profile-field">
                                        <label>State <span class="text-danger">*</span></label>
                                        <select name="state" id="state" class="form-select shadow-none">
                                            <option value="">---Select---</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-4  mb-3">
                                    <div class=" profile-field">
                                        <label>City <span class="text-danger">*</span></label>
                                        <select name="city" id="city" class="form-select shadow-none">
                                            <option value="">---Select---</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="col-lg-12   mb-3">
                                    <div class="profile-field">
                                        <label for="Address">Address <span class="text-danger">*</span></label>
                                        <textarea placeholder="(House No, Building, Street, Area)" name="address"
                                            class="form-control shadow-none">{{$user->address}}</textarea>
                                    </div>
                                </div>



                                <div class="col-lg-6  mb-3">
                                    <div class=" profile-field">
                                        <label for="Answer">Upload Profile image <span class="text-danger">image size
                                                must be 250 x 200
                                                pixels</span></label>
                                        <input type="file" name="profile_image" class="form-control shadow-none inp-file-pd">
                                         @if($user->profile_image)
                                            <img src="{{asset($user->profile_image)}}" style="width:150px;height:80px;object-fit:cover; border-radius:10px; margin-top:10px;"/>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-lg-6  mb-3">
                                    <div class=" profile-field">
                                        <label for="Answer">Upload Banner image <span class="text-danger">image size
                                                must be 250 x 200
                                                pixels</span></label>
                                        <input type="file" name="banner_image" class="form-control shadow-none inp-file-pd">
                                    </div>
                                </div>
                                <!-- <div class="col-lg-12 mb-3">
                                    <div class="area-box profile-field">
                                        <h3>Add Video Profile</h3>
                                        <label for="Answer"><span class="text-danger">Video Link - sample:
                                                https://www.youtube.com/embed/538cRSPrwZU</span></label>
                                        <textarea placeholder="" class="form-control shadow-none"></textarea>
                                    </div>
                                </div> -->
                                <div class="col-lg-12 mb-3">
                                    <div class="area-box profile-field">
                                        <h3>Career Information</h3>
                                        <div class="row">
                                            <div class="col-lg-6 mb-3">
                                                <label>Job Experience <span class="text-danger">*</span></label>
                                                <select name="experience" id="experience" class="form-select shadow-none">
                                                    <option value="">---Select---</option>
                                                      @foreach($experience as $exp)
                                                        <option value="{{$exp->id}}" {{ old('experience', $user->experience ?? '') == $exp->id ? 'selected' : '' }}>{{$exp->name}}</option>
                                                        @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-6 mb-3">
                                                <label>Career Level <span class="text-danger">*</span></label>
                                                <select name="career_level" id="career_level" class="form-select shadow-none">
                                                    <option value="">---Select---</option>
                                                    @foreach($career as $car)
                                                    <option value="{{$car->id}}" {{ old('career_level', $user->career_level ?? '') == $car->id ? 'selected' : '' }}>{{$car->name}}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-6 mb-3">
                                                <label>Select Industry <span class="text-danger">*</span></label>
                                                <select name="industry" id="industry" class="form-select shadow-none">
                                                    <option value="">---Select---</option>
                                                     @foreach($industry as $indus)
                                                    <option value="{{$indus->id}}" {{ old('industry', $user->industry ?? '') == $indus->id ? 'selected' : '' }}>{{$indus->name}}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-6 mb-3">
                                                <label>Functional Area <span class="text-danger">*</span></label>
                                                <select name="functional_area" id="functional_area" class="form-select shadow-none">
                                                    <option value="">---Select---</option>
                                                    @foreach($functional as $func)
                                                    <option value="{{$func->id}}" {{ old('functional_area', $user->functional_area ?? '') == $func->id ? 'selected' : '' }}>{{$func->name}}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-lg-4 mb-3">
                                                <label>Salary Currency <span class="text-danger">*</span></label>
                                                 <input type="text" class="form-control shadow-none" name="salary_currency" value="{{old('salary_currency',$user->salary_currency)}}">
                       
                                            </div>
                                            <div class="col-lg-4 mb-3">
                                                <label>Current Salary <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control shadow-none" name="current_salary" value="{{old('current_salary',$user->current_salary)}}">
                                            </div>
                                            <div class="col-lg-4 mb-3">
                                                <label>Expected Salary <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control shadow-none" name="expected_salary" value="{{old('expected_salary',$user->expected_salary)}}">
                                            </div>
                                        </div>

                                    </div>
                                </div>
                                <div class="col-lg-12 mb-3">
                                    <div class="area-box profile-field">
                                        <h3 style="margin-bottom: 10px;">Summary</h3>

                                        <textarea placeholder="" name="summary" class="form-control shadow-none">{{old('summary',$user->summary)}}</textarea>
                                    </div>
                                </div>

                                <div class="col-lg-12  mb-3">
                                    <button type="submit" class="profile-sub-btn">Submit</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </section>





<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function () {

    let oldCountry = "{{ old('country', $user->country ?? '') }}"; // country_id
    let oldState   = "{{ old('state', $user->state ?? '') }}";     // state_id
    let oldCity    = "{{ old('city', $user->city ?? '') }}";       // city_id

    // ✅ Load states if editing
    if (oldCountry) {
        loadStates(oldCountry, oldState, oldCity);
    }

    // ✅ Country change
    $("#country").change(function () {
        let country_id = $(this).val();
        loadStates(country_id, null, null);
    });

    // ✅ Load States (from backend)
    function loadStates(country_id, selectedState = null, selectedCity = null) {

        $("#state").html('<option value="">--- Select ---</option>');
        $("#city").html('<option value="">--- Select ---</option>');

        if(country_id) {
            $.ajax({
                url: "{{ url('get-states') }}/" + country_id,
                type: "GET",
                success: function (data) {

                    $.each(data, function (key, value) {

                        let selected = (value.id == selectedState) ? 'selected' : '';

                        $("#state").append(
                            `<option value="${value.id}" ${selected}>${value.name}</option>`
                        );
                    });

                    // ✅ Load cities if editing
                    if (selectedState) {
                        loadCities(selectedState, selectedCity);
                    }
                }
            });
        }
    }

    // ✅ State change
    $("#state").change(function () {
        let state_id = $(this).val();
        loadCities(state_id, null);
    });

    // ✅ Load Cities (from backend)
    function loadCities(state_id, selectedCity = null) {

        $("#city").html('<option value="">--- Select ---</option>');

        if(state_id) {
            $.ajax({
                url: "{{ url('get-cities') }}/" + state_id,
                type: "GET",
                success: function (data) {

                    $.each(data, function (key, value) {

                        let selected = (value.id == selectedCity) ? 'selected' : '';

                        $("#city").append(
                            `<option value="${value.id}" ${selected}>${value.name}</option>`
                        );
                    });
                }
            });
        }
    }

});
</script>
<script>
document.getElementById('openToWork').addEventListener('change', function() {
    let status = this.checked ? 1 : 0;

    $.ajax({
        url: "{{ route('toggle_open_to_work') }}",
        type: "POST",
        data: {
            _token: '{{ csrf_token() }}',
            status: status
        },
        success: function(res){
            if(res.status === 'success'){
                console.log('Open to Work updated');
            }
        }
    });
});
</script>

@endsection

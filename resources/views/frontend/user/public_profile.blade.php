@extends('frontend.layouts.app')
@section('content')
<style>

.open-to-work-ribbon {
     position: absolute;
    top: 10px;
    right: -40px;
    transform: rotate(45deg);
    width: 160px;
    background: #28a745;
    color: white;
    text-align: center;
    padding: 8px 0;
    font-weight: bold;
    box-shadow: 0 3px 6px rgba(0,0,0,0.2);
    font-size: 12px;
    padding-right:7px;
    
}

.profile-preview-main a.cv-download {
  
    margin-bottom: -110px !important;
}
</style>
  <section class="section-padding border-top">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <div class="profile-baner">
                        @if($user->banner_image)
                            <img src="{{asset($user->banner_image)}}" alt="">
                        @else
                        <img src="{{asset('front_assets/images/banner/1.jpg')}}" alt="">
                        @endif

                    </div>
                    <div class="profile-preview profile-preview-main">
                        @if($user->profile_image)
                        <img src="{{asset($user->profile_image)}}" alt="">
                        @else
                        <img src="{{asset('front_assets/images/user.png')}}" alt="">
                        @endif
                         @if($user->open_to_work)
                        <div class="open-to-work-ribbon">
                            Open to Work
                        </div>
                        @endif
                        <div>
                            <h3>{{$user->first_name}} {{$user->last_name}}</h3>
                            <p><i class="fa-solid fa-location-dot"></i> {{$user->cities->name ?? ''}}, {{$user->states->name?? ''}}</p>
                            <p><i class="fa-solid fa-phone"></i>{{$user->phone}}</p>
                            <p><i class="fa-solid fa-envelope"></i>{{$user->email}}</p>
                        </div>
                        <a href="" class="cv-download">Download CV</a>
                    </div>
                    <div class="view-profile-content">
                        <h3>About Me</h3>
                        <p>{{$user->summary}}</p>
                        <hr>
                      {{--  <h3>Skills</h3>
                        <ul>
                            @foreach($skills as $skill)
                            <li>
                                <h6>{{$skill->skill->name ?? ''}}</h6>
                                <p>{{$skill->experience->name ?? ''}}</p>
                            </li>
                            @endforeach
                            
                        </ul>
                        <hr>
                        <h3>Languages</h3>
                        <ul>
                             @foreach($language as $lang)
                            <li>
                                <h6>{{$lang->language}}</h6>
                                <p>{{$lang->proficiency_level}}</p>
                            </li>
                           @endforeach

                        </ul>
                        <hr>
                        <h3>Experience</h3>
                        <div class="row mb--20">
                            @foreach($experience as $exp)
                            <div class="col-lg-4 mb-3">
                                <div class="profile-experience">
                                    <h5>{{$exp->title}}</h5>
                                    <p><i class="fa-solid fa-location-dot"></i> {{$exp->cities->name ?? ''}}, {{$exp->states->name ?? ''}}</p>
                                    <p><i class="fa-solid fa-building"></i> Axnol Digital solutions</p>
                                    <p><i class="fa-solid fa-calendar"></i> From {{$exp->start_date}} - {{$exp->end_date}}</p>

                                </div>
                            </div>
                            @endforeach
                            
                        </div>
                        <hr>
                        <h3>Education</h3>
                        <div class="row mb--20">
                            @foreach($education as $edu)
                            <div class="col-lg-4 mb-3">
                                <div class="profile-education">
                                    <h5>{{$edu->title}}<br><span>2016 - 2022</span></h5>
                                    <p><i class="fa-solid fa-location-dot"></i> {{$edu->cities->name ?? ''}}, {{$edu->states->name ?? ''}}</p>
                                    <p><i class="fa-solid fa-graduation-cap"></i>{{$edu->degreeLevel->name ?? ''}}</p>
                                    <p><i class="fa-solid fa-school"></i> {{$edu->institution}}</p>

                                </div>
                            </div>
                            @endforeach
                            
                        </div>
                        <hr>
                        <h3>Portfolio</h3>
                        <div class="row">
                            @foreach($projects as $project)
                            <div class="col-lg-4 mb-3">
                                <div class="project-box-profile">
                                    <a href="{{$project->project_url}}">
                                        <img src="{{asset($project->project_image)}}" alt="">
                                        <p>{{$project->project_name}}</p>
                                    </a>
                                </div>
                            </div>
                            @endforeach
                            
                        </div> --}}
                    </div>
                </div>
                <div class="col-lg-4 left-pd">
                    <div class="view-public-profile-right">
                        <h4>Contact Information</h4>
                        <ul class="contact-info">
                            <li><i class="fa-solid fa-location-dot"></i>{{$user->cities->name ?? ''}}, {{$user->states->name ?? ''}}</li>
                            <li><i class="fa-solid fa-phone"></i>{{$user->phone}}</li>
                            <li><i class="fa-solid fa-phone"></i>{{$user->mobile_no}}</li>
                            <li><i class="fa-solid fa-envelope"></i>{{$user->email}}</li>
                        </ul>
                    </div>
                    <div class="view-public-profile-right">
                        <h4>Candidate Details</h4>
                        <ul class="candidate-info">
                            <li>
                                <h6>Verified</h6>
                                <p>{{$user->verified}}</p>
                            </li>
                            <li>
                                <h6>Ready for Hire</h6>
                                <p>Yes</p>
                            </li>
                            <li>
                                <h6>Age</h6>
                                <p> {{ \Carbon\Carbon::parse($user->dob)->age }} Years</p>
                            </li>
                            <li>
                                <h6>Gender</h6>
                                <p>{{$user->genders->name ?? ''}}</p>
                            </li>
                            <li>
                                <h6>Marital Status</h6>
                                <p>{{$user->marital->name ?? ''}}</p>
                            </li>
                            <li>
                                <h6>Experience</h6>
                                <p>{{$user->exp->name ?? ''}}</p>
                            </li>
                            <li>
                                <h6>Career Level</h6>
                                <p>{{$user->career->name ?? ''}}</p>
                            </li>
                            <li>
                                <h6>Current Salary</h6>
                                <p>₹ {{$user->current_salary ?? ''}}</p>
                            </li>
                            <li>
                                <h6>Expected Salary</h6>
                                <p>₹ {{$user->expected_salary ?? ''}}</p>
                            </li>
                        </ul>
                    </div>
                    <!-- <div class="view-public-profile-right">
                        <h4>Video Profile</h4>
                        <video  controls>
                            <source src="../assets/video/1.mp4" type="video/mp4">
                        </video>
                    </div> -->
                </div>
            </div>

        </div>
    </section>

@endsection
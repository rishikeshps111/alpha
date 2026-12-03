@extends('frontend.layouts.app')
@section('content')
<section class=" bg-light">
        <div class="container-fluid ps-0">
            <div class="row">
                <div class="col-lg-12 px-0">
                    <div class="home-second-baner-img">
                        @if($banner->banner_image)
                        <img src="{{asset($banner->banner_image)}}" alt="">
                        @endif
                         <div class="home-search-secondry-box">
                        <div class="home-baner-2-search">
                            <h1>{{$banner->title}}</h1>
                            <p>{{$banner->sub_title}}</p>
                            <form class="home-baner-search" action="{{ route('jobs') }}" method="GET">

                                <input type="text" name="keyword" class="form-control shadow-none"
                                    placeholder="Enter Skills or Job Title">
                                <select name="functional" id="functional_area" class="form-select shadow-none">
                                    <option value="">Select Functional Area</option>
                                    @foreach($functional as $func)
                                    <option value="{{$func->id}}">{{$func->name}}</option>
                                    @endforeach
                                </select>
                                <button type="submit"> <i class="fa-solid fa-magnifying-glass"></i></button>
                            </form>
                        </div>
                    </div>
                    </div>
                </div>
               
            </div>

        </div>

    </section>

    <div class="section-padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">

                        <h3><span class="l-span"></span>Hiring Companies<span class="r-span"></span></h3>
                        <p>Explore job opportunities from a wide range of top companies actively
                            hiring across various roles and industries.</p>
                    </div>
                </div>
            </div>
            <div class="row mtop-cs">
                <div class="col-lg-12">
                    <div class="owl-carousel owl-theme company-carousel">
                        @foreach($company as $com)
                        <div class="item">
                            <div class="job-company-box">
                                <img src="{{asset($com->company_logo)}}" alt="">
                                <h3>{{$com->company_name}}</h3>
                                <p>{{$com->cities->name ?? ''}}</p>
                                <a href="{{ route('jobs', ['company' => $com->id]) }}">{{ $com->jobs_count }} Open Jobs</a>
                            </div>
                        </div>
                        @endforeach
                        
                    </div>

                </div>
            </div>
        </div>
    </div>

    <section class="section-padding bg-light-cs">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">

                        <h3><span class="l-span"></span>Featured Jobs<span class="r-span"></span></h3>
                        <p>Discover opportunities tailored just for you</p>
                    </div>
                </div>
            </div>
            <div class="row mtop-cs">
                @foreach($featured_job as $job)
                <div class="col-xl-3 col-lg-4 col-md-6 mb-3-cs">
                    <div class="featured-box job-card" data-url="{{ route('job_detail', $job->id) }}" style="cursor: pointer;">
                        <div class="job-top-box">
                            <i class="fa-solid fa-suitcase"></i>
                            <p>{{$job->type->name}}</p>
                            <a href="javascript:void(0)"  class="btn-circle-cs favourite-btn"  data-id="{{ $job->id }}"><i class="fa-solid fa-heart {{ auth()->check() && auth()->user()->favouriteJobs->contains($job->id) ? 'text-danger' : '' }}"></i></a>
                        </div>
                        <h3><a href="{{route('job_detail',$job->id)}}">{{$job->title}}</a></h3>
                        <p class="job-loc"><i class="fa-solid fa-location-dot"></i>{{$job->cities->name}}</p>
                          @if($job->experience)
                                <p  style="margin:0px !important"><strong><i class="fa-solid fa-briefcase"></i> </strong> {{ $job->experience->name }}</p>
                            @endif
                
                          <div class="job-skill-p">
                                <!-- Skills -->
                            @if($job->skill())
                                <p><strong><i class="fa-solid fa-laptop-code"></i> </strong>
                                    @foreach($job->skill() as $skill)
                                        <span class="badge bg-light text-dark">{{ $skill->name }}</span>
                                    @endforeach
                                </p>
                            @endif
                          </div>
                        <div class="job-box-bottom">
                            @if($job->company->company_logo)
                            <img src="{{$job->company->company_logo}}" alt="">
                            @endif
                            <div>
                                <h6>{{$job->company->company_name}}</h6>
                                <p>{{ \Carbon\Carbon::parse($job->created_at)->format('d M Y') }}</p>
                            </div>

                        </div>
                        <a href="{{route('job_detail',$job->id)}}" class="ap-now-btn">Apply Now</a>
                    </div>
                </div>
                @endforeach                
            </div>
        </div>
    </section>
    <section class="section-padding ">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">

                        <h3><span class="l-span"></span>Jobs by Cities<span class="r-span"></span></h3>
                        <p>Explore opportunities in your preferred location</p>
                    </div>
                </div>
            </div>
            <div class="row mtop-cs">

                <div class="col-lg-12">
                    <div class="owl-carousel owl-theme city-carousel">
                        @foreach($cities as $city)
                        <div class="item">
                            <div class="job-city-box">
                                @if($city->image)
                                <img src="{{asset($city->image)}}" alt="">
                                @endif
                                <div class="job-city-box-bottom">
                                    <h3>{{$city->name}}</h3>
                                    <p>{{ $city->jobs->count() }} Open Jobs</p>
                                    <a href="{{ route('jobs', ['location' => $city->name]) }}">View</a>
                                </div>
                            </div>
                        </div>
                        @endforeach                       

                    </div>

                </div>
            </div>

        </div>
    </section>
    <section class="section-padding bg-light-cs">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">
                        <h3><span class="l-span"></span>Latest Jobs<span class="r-span"></span></h3>
                        <p>Stay updated with the newest opportunities</p>
                    </div>
                </div>
            </div>
            <div class="row mtop-cs">
                @foreach($latest_job as $job)
                <div class="col-lg-3 mb-3-cs">
                    
                     <div class="featured-box job-card" data-url="{{ route('job_detail', $job->id) }}" style="cursor: pointer;">
                        <div class="job-top-box">
                            <i class="fa-solid fa-suitcase"></i>
                            <p>{{$job->type->name}}</p>
                             <a href="javascript:void(0)"  class="btn-circle-cs favourite-btn"  data-id="{{ $job->id }}"><i class="fa-solid fa-heart {{ auth()->check() && auth()->user()->favouriteJobs->contains($job->id) ? 'text-danger' : '' }}"></i></a>
                        </div>
                        <h3><a href="{{route('job_detail',$job->id)}}">{{$job->title}}</a></h3>
                        <!--{{$job->company->company_name}} --->
                        <p class="job-loc"><i class="fa-solid fa-location-dot"></i> {{$job->cities->name}}</p>
                          @if($job->experience)
                                <p  style="margin:0px !important"><strong><i class="fa-solid fa-briefcase"></i> </strong> {{ $job->experience->name }}</p>
                            @endif
                
                          <div class="job-skill-p">
                                <!-- Skills -->
                            @if($job->skill())
                                <p><strong><i class="fa-solid fa-laptop-code"></i> </strong>
                                    @foreach($job->skill() as $skill)
                                        <span class="badge bg-light text-dark">{{ $skill->name }}</span>
                                    @endforeach
                                </p>
                            @endif
                          </div>
                        <div class="job-box-bottom">
                            @if($job->company->company_logo)
                        <img src="{{$job->company->company_logo}}" alt="">
                        @endif
                            <div>
                                <h6>{{$job->company->company_name}}</h6>
                                <p>{{ \Carbon\Carbon::parse($job->created_at)->format('d M Y') }}</p>
                            </div>

                        </div>
                        <a href="{{route('job_detail',$job->id)}}" class="ap-now-btn">Apply Now</a>
                    </div>
                    
                </div>
                @endforeach
            </div>
        </div>

    </section>
    <section class="section-padding ">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">
                        <h3><span class="l-span"></span>Browse Jobs By Functional Areas<span class="r-span"></span></h3>
                        <p>Explore opportunities across different fields</p>
                    </div>
                </div>
            </div>
            <div class="row mtop-cs">
                <div class="col-lg-12">
                    <div class="owl-carousel owl-theme cat-carousel">
                        @foreach($functional as $func)
                        <div class="item">
                            <div class="category-box">
                                <a href="{{ route('jobs', ['functional' => $func->id]) }}">
                                    @if(isset($func->featured_image))
                                    <img src="{{asset('uploads/functional_areas/' .$func->featured_image)}}" alt="">
                                    @endif
                                    <p>{{$func->name}}</p>
                                </a>
                            </div>
                        </div>
                        @endforeach
                        
                    </div>
                </div>
            </div>

        </div>

    </section>

    <div class="rts-cta-area-six ptb--100 bg_image">
        <div class="container">
            <div class="row">
                 <div class="col-lg-12">
                    <div class="cta-main-wrapper-six">
                        <div>
                            <h3>
                                {{$cta->title}}
                            </h3>
                            <p>{{$cta->subtitle}}</p>
                        </div>
                        <a href="{{$cta->button_link}}" class="rts-btn btn-primary">{{$cta->button_title}}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{--<section class="section-padding ">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">
                        <h3>Featured Candidates</h3>
                        <p>Explore profiles of top job seekers</p>
                    </div>
                </div>
            </div>
            <div class="row mtop-cs">
                @foreach($candidates as $candi)
                <div class="col-xl-3">
                    <div class="ux-card-wrapper">
                         @if($candi->open_to_work)
                            <div class="ux-featured-badge">Open to Work</div>
                        @endif

                        <div class="ux-card">
                            <div class="ux-avatar-wrap">
                                <img src="{{asset($candi->profile_image)}}" alt="Profile" class="ux-avatar">
                            </div>

                            <h2 class="ux-name">{{$candi->first_name .' '.$candi->middle_name.' '.$candi->last_name}}</h2>
                            <!-- <p class="ux-role">Accountant</p> -->

                            <div class="ux-info">
                                <div class="ux-info-item">
                                    <span class="ux-icon"><i class="fa-solid fa-chart-line"></i></span>
                                    <span>{{$candi->career->name}}</span>
                                </div>
                                <div class="ux-info-item">
                                    <span class="ux-icon"><i class="fa-solid fa-location-dot"></i></span>
                                    <span>{{$candi->state}}</span>
                                </div>
                            </div>
                            
                            <a href="{{route('public_profile',$candi->id)}}" class="ux-btn">View Profile</a>
                        </div>
                    </div>
                </div>
                @endforeach              
                               
            </div>


        </div>

    </section> --}}


    <div class="rts-business-goal-area-wrapper-6 rts-section-gap section-padding bg-light">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">
                        <h3><span class="l-span"></span>How It Works<span class="r-span"></span></h3>
                        <p>Simple steps to get started</p>
                    </div>
                </div>
            </div>
            <div class="row">

                <div class="row g-0 g-md-5 mt--10 align-items-center">
                    <div class="col-lg-5 pr--60 pr_md--0 pr_sm--0">
                        <nav>
                            <div class="">
                                 @foreach($howItWorks as $step)
                                <div class="nav-link ">
                                    <div class="business-goal-main-wrapper-6">
                                        <div class="left-icon-number">
                                             {{ $step->step_number }}
                                        </div>
                                        <div class="inner-content">
                                           <h5 class="title">{{ $step->title }}</h5>
                                            <p class="disc">{{ $step->description }}</p>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                                
                            </div>
                        </nav>
                    </div>
                    <div class="col-lg-7">
                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="nav-home" role="tabpanel"
                                aria-labelledby="nav-home-tab" tabindex="0">
                                <div class="thumbnail-area-wrapper-inner-6 images-works">
                                    @if($howItWorks->first() && $howItWorks->first()->image)
                                        <img src="{{ asset($howItWorks->first()->image) }}" alt="">
                                     @endif
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- rts testimonials area start -->
    <div
        class="rts-testimonials-area-wrapper rts-section-gap bg_testimonials-6 bg_image section-padding bg-dark-section bg-light-cs">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">
                        <h3 class="text-white"><span class="l-span"></span>Testimonials<span class="r-span"></span></h3>
                        <p class="text-white">Success stories that inspire</p>
                    </div>
                </div>
            </div>
            <div class="row g-5 mtop-cs">

                <div class="col-lg-12">
                    <div class="testimonails-main-wraqpper-6">
                        <div class="swiper mySwiper-testimoanils-6" dir="ltr">
                            <div class="swiper-wrapper">
                                @foreach($testimonial as $testi)
                                <div class="swiper-slide">
                                    <div class="single-testimonials-6">
                                        <div class="top">
                                            <h5 class="title">{{$testi->title}}</h5>
                                            <p class="disc">
                                                “{{$testi->testimonial}}”
                                            </p>
                                        </div>
                                        <div class="botton-content">
                                            <div class="avatar-area">
                                                <!--<div class="thumbnail">-->
                                                <!--    <img src="assets/images/nouser.jpg" alt="">-->
                                                <!--</div>-->
                                                <div class="inner">
                                                    <h5 class="title">{{$testi->name}}</h5>

                                                </div>
                                            </div>
                                            <div class="stars-area">
                                                 @for($i = 1; $i <= 5; $i++)
                                                    <i class="fa-solid fa-star" style="color: {{ $i <= $testi->rating ? '#ffc107' : '#ccc' }}"></i>
                                                @endfor
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                               
                            </div>
                            <!-- <div class="swiper-pagination"></div> -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>



<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // Make the card clickable
    document.querySelectorAll('.job-card').forEach(function(card){
        card.addEventListener('click', function(e){
            // Ignore clicks on the favourite button
            if(!e.target.closest('.favourite-btn')){
                window.location = card.dataset.url;
            }
        });
    });
</script>
<script>
$(document).on('click', '.favourite-btn', function () {
    let btn = $(this);
    let jobId = btn.data('id');

    $.ajax({
        url: "{{ url('job/favourite') }}/" + jobId,
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}"
        },
        success: function (res) {
            if(res.status === 'guest') {
                // User not logged in
                Swal.fire({
                    icon: 'warning',
                    title: 'Login Required',
                    text: 'Please login first to add favourites.',
                    confirmButtonText: 'Login'
                }).then((result) => {
                    if(result.isConfirmed){
                        window.location.href = "{{ route('auth') }}"; // redirect to login
                    }
                });
            }
            else if (res.status === 'added') {
                btn.find('i').addClass('text-danger');
                Swal.fire({
                    icon: 'success',
                    title: 'Added!',
                    text: 'Job added to your favourites.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
            else if (res.status === 'removed') {
                btn.find('i').removeClass('text-danger');
                Swal.fire({
                    icon: 'info',
                    title: 'Removed!',
                    text: 'Job removed from your favourites.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        },
        error: function(xhr) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: 'Something went wrong!',
            });
        }
    });
});
</script>

  @endsection  
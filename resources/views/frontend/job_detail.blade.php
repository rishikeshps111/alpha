@extends('frontend.layouts.app')
@section('content')

<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

 <section class="section-padding bg-light-cs">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title job-search-title">

                        <h3>One million success stories. Start yours today.</h3>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="search-baner">
                        <form  action="{{ route('jobs') }}"  method="GET">
                            <div class="row">
                                <div class="col-lg-4">
                                    <div class="search-field">
                                        <i class="fa-solid fa-location-dot"></i>
                                        <input type="text" class="form-control shadow-none" name="location" id="location"
                                            placeholder="Search Location">
                                        <ul class="list-group position-absolute w-100" id="location-suggestions" style="z-index: 1000;"></ul>
                                    </div>
                                </div>
                                <div class="col-lg-8">
                                    <div class="search-field">
                                        <i class="fa-solid fa-magnifying-glass"></i>
                                        <input type="text" class="form-control shadow-none" name="keyword" id="keyword"
                                            placeholder="Enter Skills or Job Title">
                                    </div>
                                </div>
                            </div>
                            <button class="btn-search-baner" type="submit"><i
                                    class="fa-solid fa-arrow-right-long"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="section-padding">
        <div class="container">
            <div class="row">
               
                <div class="col-lg-8">
                    <div class="job-details-right">
                        <div class="job-details-right-top">
                            <h3>{{$job->title}}</h3>
                            <div class="job-details-right-top-btns">
                                @php
                                    $isLoggedIn = auth()->check();
                                    $hasApplied = $isLoggedIn && auth()->user()->appliedJobs->contains($job->id);
                                @endphp
                                
                                <a href="{{ $isLoggedIn ? 'javascript:void(0)' : route('auth') }}"
                                   class="apply-now-btn {{ $hasApplied ? 'applied' : '' }}"
                                   data-id="{{ $job->id }}"
                                   @if($isLoggedIn && !$hasApplied)
                                       data-bs-toggle="modal" data-bs-target="#applyModal"
                                   @endif >
                                    
                                   {{ !$isLoggedIn ? 'Login to Apply' : ($hasApplied ? 'Applied' : 'Apply Now') }}
                                </a>
                                <a href="#!" class="btn-circle-cs share-btn"  data-url="{{ route('job_detail', $job->id) }}"><i class="fa-solid fa-share-nodes"></i></a>
                                <a href="javascript:void(0)"  class="btn-circle-cs favourite-btn"  data-id="{{ $job->id }}"><i class="fa-solid fa-heart {{ auth()->check() && auth()->user()->favouriteJobs->contains($job->id) ? 'text-danger' : '' }}"></i></a>
                        
                            </div>
                        </div>
                        <div class="job-details-content">
                            @if($job->hide_salary == 'No')
                            <h5>Monthly: ₹ {{$job->salary_from}} - ₹ {{$job->salary_to}}</h5>
                            @endif
                            <h6>Date Posted:  {{ $job->created_at->format('M d, Y') }}</h6>
                            <hr>
                            <div class="job-detailed-info">
                                <h3 style="margin-bottom: 15px;">Job Detail</h3>
                                <ul>
                                    <li>
                                        <h6>Location</h6>
                                        <p>{{$job->cities->name}}, {{$job->states->name}}, {{$job->countries->name}}</p>
                                    </li>
                                    <li>
                                        <h6>Job Type:</h6>
                                        <p>{{$job->type->name}}</p>
                                    </li>
                                    <li>
                                        <h6>Shift:</h6>
                                        <p>{{$job->shift->name}}</p>
                                    </li>
                                    <li>
                                        <h6>Career Level:</h6>
                                        <p>{{$job->career->name}}</p>
                                    </li>
                                    <li>
                                        <h6>Positions:</h6>
                                        <p>{{$job->positions}}</p>
                                    </li>
                                    <li>
                                        <h6>Experience:</h6>
                                        <p>{{$job->experience->name}}</p>
                                    </li>
                                    <li>
                                        <h6>Gender:</h6>
                                        <p>{{$job->genders->name}}</p>
                                    </li>
                                    <li>
                                        <h6>Degree:</h6>
                                        <p>{{$job->degree->name}}</p>
                                    </li>
                                </ul>

                            </div>
                            <h3>Job Description</h3>
                            {!! $job->description !!}
                        </div>
                        <div class="job-skilled-bottom">
                            <h3>Skills Required</h3>
                            <ul>
                                 @php
                                    $selectedSkills = json_decode($job->job_skills, true) ?? [];
                                @endphp

                                @foreach($selectedSkills as $skillId)
                                    @php
                                        $skill = \App\Models\JobSkill::find($skillId);
                                    @endphp

                                    @if($skill)
                                        <li><a href="#!">{{ $skill->name }}</a></li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
                 <div class="col-lg-4">
                    <div class="comapny-overview">
                        <h3>Company Overview</h3>
                        <div class="company-overview-inner">
                            @if($job->company->company_logo)
                            <img src="{{asset($job->company->company_logo)}}" alt="">
                            @endif
                            <div>
                                <h5>{{$job->company->company_name}}</h5>
                                <p><i class="fa-solid fa-location-dot"></i>{{$job->company->cities->name}},{{$job->company->states->name}}</p>
                                <p><i class="fa-solid fa-phone"></i>{{$job->company->phone_no}}</p>
                            </div>
                        </div>
                    </div>
                    <div class="related-jobs">
                        <h3>Related Jobs</h3>
                        <div class="owl-carousel owl-theme related-carousel carousel-btn2">
                              @foreach($related_jobs as $job)
                            <div class="item">
                                 <div class="featured-box">
                                    <div class="job-top-box">
                                        <i class="fa-solid fa-suitcase"></i>
                                        <p>{{$job->type->name ?? ''}}</p>
                                           <a href="javascript:void(0)"  class="btn-circle-cs favourite-btn"  data-id="{{ $job->id }}"><i class="fa-solid fa-heart {{ auth()->check() && auth()->user()->favouriteJobs->contains($job->id) ? 'text-danger' : '' }}"></i></a>
                       
                                    </div>
                                    <h3><a href="{{route('job_detail',$job->id)}}">{{$job->title}}</a></h3>
                                    <p class="job-loc"><i class="fa-solid fa-location-dot"></i>{{$job->cities->name}}</p>
                                     @if($job->experience)
                                        <p  style="margin:0px !important"><strong><i class="fa-solid fa-briefcase"></i> </strong> {{ $job->experience->name }}</p>
                                    @endif
                        
                                    <!-- Skills -->
                                    @if($job->skill())
                                        <p><strong><i class="fa-solid fa-laptop-code"></i> </strong>
                                            @foreach($job->skill() as $skill)
                                                <span class="badge bg-light text-dark">{{ $skill->name }}</span>
                                            @endforeach
                                        </p>
                                    @endif
                                    <div class="job-box-bottom">
                                        @if($job->company->company_logo)
                                        <img src="{{asset($job->company->company_logo)}}" alt="">
                                        @endif
                                        <div>
                                            <h6>{{$job->company->company_name}}</h6>
                                            <p>{{ \Carbon\Carbon::parse($job->created_at)->format('d M Y') }}</p>
                                        </div>

                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


<div class="modal fade" id="applyModal" tabindex="-1" aria-labelledby="logoutLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg ">
        <div class="modal-content profile-modal-content">

             <form id="applyJobForm" enctype="multipart/form-data">
                @csrf
            <div class="modal-body">
                <div class="profile-modal">
                    <h3>Apply Now</h3>
                         <div class="row">

                            <!-- CV Select -->
                            <div class="col-lg-12 mb-3 text-sub-area">
                                <label>Select Existing CV</label>
                                <select name="cv_id" id="cv_id" class="form-select shadow-none">
                                    <option value="">-- Select CV --</option>
                                    @foreach($cvs as $cv)
                                        <option value="{{ $cv->id }}">{{ $cv->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-12 text-center mb-2">
                                <strong>OR</strong>
                            </div>
                            <div class="col-lg-12 mb-3 text-sub-area">
                                <label>Upload New CV</label>
                                <input type="file" name="cv_file" id="cv_file" class="form-control">
                            </div>
                
                            <div class="col-lg-12 mb-3 text-sub-area">
                                <label>Cover Letter</label>
                                <textarea name="cover_letter" id="cover_letter" class="form-control" rows="4" placeholder="Write your cover letter..."></textarea>
                            </div>
                
                        </div>
                </div>

            </div>
            <div class="modal-footer-profile">
                <button type="button" data-bs-dismiss="modal">Close</button>
                <button type="submit">Submit</button>

            </div>
            </form>
        </div>
    </div>
</div>
  
 
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>  
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    $('#applyJobForm').on('submit', function(e) {
        e.preventDefault();

        let jobId = $('.apply-now-btn').data('id');
        let cvId = $('#cv_id').val();
        let cvFile = $('#cv_file')[0].files[0];
        let coverLetter = $('#cover_letter').val();

        // Frontend validation
        if (!cvId && !cvFile) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Please select an existing CV or upload a new CV.'
            });
            return;
        }

        if (coverLetter && coverLetter.length < 10) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Cover letter is required (minimum 10 characters).'
            });
            return;
        }

        // Prepare FormData for AJAX
        let formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('cv_id', cvId);
        formData.append('cover_letter', coverLetter);

        if(cvFile){
            formData.append('cv_file', cvFile);
        }

        $.ajax({
            url: "{{ url('job/apply') }}/" + jobId,
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                Swal.fire('Success', res.message || 'Applied successfully!', 'success')
                    .then(() => {
                        $('#applyModal').modal('hide');
                        location.reload();
                    });
            },
            error: function(xhr) {
                let errMsg = xhr.responseJSON?.errors 
                             ? Object.values(xhr.responseJSON.errors).join('\n') 
                             : 'Something went wrong!';
                Swal.fire('Error', errMsg, 'error');
            }
        });
    });
});


</script>

<script>
$(document).ready(function() {

    $('.share-btn').click(function() {
        let url = $(this).data('url'); // job URL

        // Simple prompt to copy link
        if (navigator.share) {
            // If device supports Web Share API
            navigator.share({
                title: 'Check this job',
                url: url
            }).then(() => {
                console.log('Shared successfully');
            }).catch((err) => {
                console.error('Error sharing:', err);
            });
        } else {
            // Fallback for desktop: copy link
            prompt("Copy this job link:", url);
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
<script>
$(document).ready(function() {
    $('#location').on('keyup', function() {
        let query = $(this).val().trim();

        if (query.length < 2) {
            $('#location-suggestions').hide();
            return;
        }

        $.ajax({
            url: "{{ url('/search-location') }}",// Make sure this route points to your searchLocation method
            type: 'GET',
            data: { q: query },
            success: function(data) {
                let suggestions = $('#location-suggestions');
                suggestions.empty();

                if (data.length === 0) {
                    suggestions.hide();
                    return;
                }

                data.forEach(item => {
                    suggestions.append(`<li class="list-group-item list-group-item-action">${item.name}</li>`);
                });

                suggestions.show();
            },
            error: function() {
                $('#location-suggestions').hide();
            }
        });
    });

    // Click on suggestion to fill input
    $(document).on('click', '#location-suggestions li', function() {
        $('#location').val($(this).text());
        $('#location-suggestions').hide();
    });

    // Hide suggestions when clicking outside
    $(document).click(function(e) {
        if (!$(e.target).closest('#location').length && !$(e.target).closest('#location-suggestions').length) {
            $('#location-suggestions').hide();
        }
    });
});
</script>

@endsection
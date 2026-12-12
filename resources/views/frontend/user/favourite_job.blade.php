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
                           <li><a href="{{route('account')}}" class=""><i class="fa-solid fa-user"></i> Profile</a></li>
                            <li><a href="{{route('build_resume')}}" ><i class="fa-solid fa-file"></i>Upload
                                    Resume</a></li>
                            <li><a href="{{ route('download_default_cv') }}" ><i class="fa-solid fa-file-arrow-down"></i>Download CV</a></li>
                            <li><a href="{{route('public_profile',auth()->user()->id)}}"><i class="fa-solid fa-eye"></i>View Public Profile</a></li>
                            <li><a href="{{route('my-job_application')}}"><i class="fa-solid fa-suitcase"></i>My Job Applications</a></li>
                            <li><a href="{{route('my-favourite.jobs')}}" class="active"><i class="fa-solid fa-heart"></i>My Favourite Jobs</a></li>
                            <!-- <li><a href="job-alert.html"><i class="fa-solid fa-circle-exclamation"></i>My Job Alerts</a></li> -->
                            <li><a href="#!" data-bs-toggle="modal" data-bs-target="#logout"><i
                                        class="fa-solid fa-right-from-bracket"></i>Logout</a></li>
                        </ul>
                    </div>
                    <!-- <div class="user-dashboard-sidebar open-to-work">
                        <h3>Open to Work</h3>
                        <label class="switch">
                            <input type="checkbox">
                            <span class="slider"></span>
                        </label>
                    </div> -->
                </div>
                <div class="col-lg-9">
                    <h3 class="title-profile">Favourite Jobs</h3>
                    <div class="row">
                         @forelse($jobs as $job)
                            <div class="col-xl-4 col-lg-4 col-md-6 mb-4-cs">
                                <div class="featured-box">
                                    <div class="job-top-box">
                                        <i class="fa-solid fa-suitcase"></i>
                                        <p> {{ $job->type->name ?? '' }}</p>
                                        <a href="javascript:void(0)" class="fav-remove" data-id="{{ $job->id }}">Remove</a>
                                    </div>
                                    <h3><a href="{{ route('job_detail', $job->id) }}"> {{ $job->title }}</a></h3>
                                    <p class="job-loc"><i class="fa-solid fa-location-dot"></i> {{ $job->states->name ?? '' }}</p>
                                    <div class="job-box-bottom">
                                         @if($job->company && $job->company->company_logo)
                                            <img src="{{asset( $job->company->company_logo )}}" alt="">
                                        @endif
                                        <div>
                                            <h6>{{ $job->company->name ?? 'Company' }}</h6>
                                            <p>{{ $job->created_at->format('M d, Y') }}</p>
                                        </div>

                                    </div>
                                </div>
                            </div>
                            @empty
                                <p>No favourite jobs found</p>
                            @endforelse 

                    </div>



                </div>

            </div>
        </div>
    </section>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).on('click', '.fav-remove', function () {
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
                    timer: 1100,
                    showConfirmButton: false
                });
                 setTimeout(function(){
                    location.reload();
                }, 1100);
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

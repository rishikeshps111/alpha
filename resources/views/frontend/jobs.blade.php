@extends('frontend.layouts.app')
@section('content')

<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
 <section class="section-padding bg-light-cs-2">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title job-search-title">

                        <h3>One million success stories. Start yours today.</h3>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="search-baner">
                        <form action="">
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
                                        <input type="text" class="form-control shadow-none"
                                            placeholder="Enter Skills or Job Title" name="keyword" id="keyword">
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
                <div class="col-lg-3">
                    <div class="filters-job-left">
                        <h3><i class="fa-solid fa-filter"></i> Filters</h3>
                        <div class="accordion filter-accordion" id="filteracdParent">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#filteracd1" aria-expanded="true" aria-controls="filteracd1">
                                        Date Posted
                                    </button>
                                </h2>
                                <div id="filteracd1" class="accordion-collapse collapse show"
                                    data-bs-parent="#filteracdParent">
                                    <div class="accordion-body">
                                        <div class="filter-box-inner">
                                            <ul>
                                                <li>
                                                    <input type="radio" name="postedDate" id="posDate1" value="1">
                                                    <label for="posDate1">Last Hour</label>
                                                </li>
                                                <li>
                                                    <input type="radio" name="postedDate" id="posDate2" value="2">
                                                    <label for="posDate2">Last 24 hours</label>
                                                </li>
                                                <li>
                                                    <input type="radio" name="postedDate" id="posDate3" value="3">
                                                    <label for="posDate3">Last 7 days</label>
                                                </li>
                                                <li>
                                                    <input type="radio" name="postedDate" id="posDate4" value="4">
                                                    <label for="posDate4">Last 14 days</label>
                                                </li>
                                                <li>
                                                    <input type="radio" name="postedDate" id="posDate5" value="5">
                                                    <label for="posDate5">Last 30 days</label>
                                                </li>
                                                <li>
                                                    <input type="radio" name="postedDate" id="posDate6" value="6">
                                                    <label for="posDate6">All</label>
                                                </li>

                                            </ul>
                                        </div>

                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#filteracd2" aria-expanded="false" aria-controls="filteracd2">
                                        Job Type
                                    </button>
                                </h2>
                                <div id="filteracd2" class="accordion-collapse collapse"
                                    data-bs-parent="#filteracdParent">
                                    <div class="accordion-body">
                                        <div class="filter-box-inner">
                                            <ul>
                                                @foreach($types as $type)
                                                <li>
                                                    <input type="checkbox" id="type{{ $type->id }}" name="type[]" value="{{ $type->id }}">
                                                    <label for="type{{ $type->id }}">{{$type->name}}</label>

                                                </li>
                                                @endforeach
                                                
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#filteracd3" aria-expanded="false" aria-controls="filteracd3">
                                        Experience
                                    </button>
                                </h2>
                                <div id="filteracd3" class="accordion-collapse collapse"
                                    data-bs-parent="#filteracdParent">
                                    <div class="accordion-body">
                                        <div class="filter-box-inner">
                                            <ul>
                                                @foreach($experience as $exp)
                                                <li>
                                                    <input type="checkbox" id="experience{{ $exp->id }}" name="experience[]" value="{{ $exp->id }}">
                                                    <label for="experience{{ $exp->id }}">{{$exp->name}}</label>

                                                </li>
                                                @endforeach
                                                
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#filteracd4" aria-expanded="false" aria-controls="filteracd4">
                                        Jobs By Job Shift
                                    </button>
                                </h2>
                                <div id="filteracd4" class="accordion-collapse collapse"
                                    data-bs-parent="#filteracdParent">
                                    <div class="accordion-body">
                                        <div class="filter-box-inner">
                                            <ul>
                                                @foreach($shifts as $shift)
                                                <li>
                                                    <input type="checkbox" id="shifts{{ $shift->id }}" name="shifts[]" value="{{ $shift->id }}">
                                                    <label for="shifts{{ $shift->id }}">{{$shift->name}}</label>
                                                </li>
                                                @endforeach
                                               
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#filteracd5" aria-expanded="false" aria-controls="filteracd5">
                                        Jobs By Career Level
                                    </button>
                                </h2>
                                <div id="filteracd5" class="accordion-collapse collapse"
                                    data-bs-parent="#filteracdParent">
                                    <div class="accordion-body">
                                        <div class="filter-box-inner">
                                            <ul>
                                                @foreach($career as $car)
                                                <li>
                                                    <input type="checkbox" id="career{{ $car->id }}" name="career[]" value="{{ $car->id }}">
                                                    <label for="career{{ $car->id }}">{{$car->name}}</label>
                                                </li>
                                                @endforeach
                                                
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#filteracd6" aria-expanded="false" aria-controls="filteracd6">
                                        Jobs By Degree Level
                                    </button>
                                </h2>
                                <div id="filteracd6" class="accordion-collapse collapse"
                                    data-bs-parent="#filteracdParent">
                                    <div class="accordion-body">
                                        <div class="filter-box-inner">
                                            <ul>
                                                @foreach($degree as $deg)
                                                <li>
                                                    <input type="checkbox" id="degree{{ $deg->id }}" name="degree[]" value="{{ $deg->id }}">
                                                    <label for="degree{{ $deg->id }}">{{$deg->name}}</label>
                                                </li>
                                                @endforeach                                                
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#filteracd7" aria-expanded="false" aria-controls="filteracd7">
                                        Jobs By Industry
                                    </button>
                                </h2>
                                <div id="filteracd7" class="accordion-collapse collapse"
                                    data-bs-parent="#filteracdParent">
                                    <div class="accordion-body">
                                        <div class="filter-box-inner">
                                            <ul>
                                                @foreach($industry as $indus)
                                                <li>
                                                    <input type="checkbox" id="industry{{ $indus->id }}" name="industry[]" value="{{ $indus->id }}">
                                                    <label for="industry{{ $indus->id }}">{{$indus->name}}</label>
                                                </li>
                                                @endforeach
                                                
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#filteracd8" aria-expanded="false" aria-controls="filteracd8">
                                        Jobs By Skill
                                    </button>
                                </h2>
                                <div id="filteracd8" class="accordion-collapse collapse"
                                    data-bs-parent="#filteracdParent">
                                    <div class="accordion-body">
                                        <div class="filter-box-inner">
                                            <ul>
                                                @foreach($skills as $skill)
                                                <li>
                                                    <input type="checkbox" id="skills{{ $skill->id }}" name="skills[]" value="{{ $skill->id }}">
                                                    <label for="skills{{ $skill->id }}">{{$skill->name}}</label>
                                                </li>
                                                @endforeach
                                                
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#filteracd9" aria-expanded="false" aria-controls="filteracd9">
                                        Jobs By Functional Areas
                                    </button>
                                </h2>
                                <div id="filteracd9" class="accordion-collapse collapse"
                                    data-bs-parent="#filteracdParent">
                                    <div class="accordion-body">
                                        <div class="filter-box-inner">
                                            <ul>
                                                @foreach($functional as $func)
                                                <li>
                                                    <input type="checkbox" id="functional{{ $func->id }}" name="functional[]" value="{{ $func->id }}">
                                                    <label for="functional{{ $func->id }}">{{$func->name}}</label>
                                                </li>
                                                @endforeach
                                                
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#filteracd10" aria-expanded="false" aria-controls="filteracd10">
                                        Jobs By Company
                                    </button>
                                </h2>
                                <div id="filteracd10" class="accordion-collapse collapse"
                                    data-bs-parent="#filteracdParent">
                                    <div class="accordion-body">
                                        <div class="filter-box-inner">
                                            <ul>
                                                @foreach($company as $com)
                                                <li>
                                                    <input type="checkbox" id="company{{ $com->id }}" name="company[]" value="{{ $com->id }}">
                                                    <label for="company{{ $com->id }}">{{$com->company_name}}</label>
                                                </li>
                                                @endforeach
                                                
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="price-search">
                            <h6>Salary Range</h6>
                            <div class="price-search-inner">
                                <input type="number" class="form-control shadow-none" placeholder="Salary From" name="salary_from" id="salary_from">
                                <input type="number" class="form-control shadow-none" placeholder="Salary To" name="salary_to" id="salary_to">
                            </div>
                        </div>
                        <a href="#!" class="job-search">Search Jobs</a>
                    </div>
                </div>
                <div class="col-lg-9">
                    <div class="jobs-main-right">
                            <h3>{{ $jobs->total() }} Jobs Found 
                                <span>Showing Jobs: {{ $jobs->firstItem() ?? 0 }} - {{ $jobs->lastItem() ?? 0 }} of {{ $jobs->total() }}</span>
                            </h3>
                        <div class="row ">
                            @foreach($jobs as $job)
                            <div class="col-xl-4 col-lg-4 col-md-6 mb-4-cs">
                                <div class="featured-box job-card" data-url="{{ route('job_detail', $job->id) }}" style="cursor: pointer;">
                                    <div class="job-top-box">
                                        <i class="fa-solid fa-suitcase"></i>
                                        <p>{{$job->type->name ?? ''}}</p>
                                        <a href="javascript:void(0)" 
                                           class="btn-circle-cs favourite-btn" 
                                           data-id="{{ $job->id }}">
                                           <i class="fa fa-heart {{ auth()->check() && auth()->user()->favouriteJobs->contains($job->id) ? 'text-danger' : '' }}"></i>
                                        </a>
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
                                        @if($job->company && $job->company->company_logo)
                                            <img src="{{asset( $job->company->company_logo )}}" alt="">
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
                </div>
            </div>
        </div>
    </section>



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
$(document).ready(function(){

    function fetchJobs() {
        let data = {
            postedDate: $('input[name="postedDate"]:checked').val(),
            types: $('input[name="type[]"]:checked').map(function(){ return this.value; }).get(),
            experience: $('input[name="experience[]"]:checked').map(function(){ return this.value; }).get(),
            shifts: $('input[name="shift[]"]:checked').map(function(){ return this.value; }).get(),
            career: $('input[name="career[]"]:checked').map(function(){ return this.value; }).get(),
            degree: $('input[name="degree[]"]:checked').map(function(){ return this.value; }).get(),
            industry: $('input[name="industry[]"]:checked').map(function(){ return this.value; }).get(),
            skills: $('input[name="skills[]"]:checked').map(function(){ return this.value; }).get(),
            functional: $('input[name="functional[]"]:checked').map(function(){ return this.value; }).get(),
            company: $('input[name="company[]"]:checked').map(function(){ return this.value; }).get(),
            salary_from: $('#salary_from').val(),
            salary_to: $('#salary_to').val(),
        };

        $.ajax({
            url: "{{ route('jobs') }}",
            type: "GET",
            data: data,
            success: function(res){
                $('.jobs-main-right').html(res);
            }
        });
    }

    $('input[type="checkbox"], input[type="radio"]').change(fetchJobs);

    $('.job-search').click(function(e){
        e.preventDefault();
        fetchJobs();
    });

});

$('#jobSearchForm').submit(function(e){
    e.preventDefault();
    let location = $('#location').val().trim().replace(/\s+/g, ' ');
    $('#location').val(location);

    let keyword = $('#keyword').val().trim().replace(/\s+/g, ' ');
    $('#keyword').val(keyword);
    let formData = $(this).serialize();

    $.ajax({
        url: "{{ route('jobs') }}",
        type: "GET",
        data: formData,
        success: function(res){
            // Convert HTML string into jQuery object
            $('.jobs-main-right').html(res);
        },
        error: function(err){
            console.error(err);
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



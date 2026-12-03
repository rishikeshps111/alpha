@extends('frontend.layouts.app')
@section('content')

<section class="section-padding">
        <div class="container">
            <div class="row">

                <div class="col-lg-8">
                    <div class="job-details-right">
                        <div class="comapny-overview mb-3-cs">
                            <h3>Company Overview</h3>
                            <div class="company-overview-inner">
                                <img src="{{asset($company->company_logo)}}" alt="">
                                <div>
                                    <h5>{{$company->company_name}}</h5>
                                    <p><i class="fa-solid fa-location-dot"></i>{{$company->cities->name}},{{$company->states->name}}</p>
                                    <p><i class="fa-solid fa-phone"></i>{{$company->phone_no}}</p>
                                </div>
                            </div>
                        </div>
                        <div class="job-details-content">

                            <h3>About Company</h3>
                            {!! $company->detail !!}

                        </div>

                    </div>
                </div>
                <div class="col-lg-4">

                    <div class="related-jobs mt-0">
                        <h3>Current Openings</h3>
                        <div class="owl-carousel owl-theme related-carousel carousel-btn2">
                             @foreach($company->jobs as $job)
                            <div class="item">
                                <div class="featured-box">
                                    <div class="job-top-box">
                                        <i class="fa-solid fa-suitcase"></i>
                                        <p>{{ $job->type->name ?? '' }}</p>
                                        <a href="#!" class="btn-circle-cs"><i class="fa-solid fa-heart"></i></a>
                                    </div>
                                    <h3><a href="{{route('job_detail',$job->id)}}">{{ $job->title}}</a></h3>
                                    <p class="job-loc"><i class="fa-solid fa-location-dot"></i>{{$job->cities->name}}</p>
                                    <div class="job-box-bottom">
                                         @if($company->company_logo)
                                            <img src="{{ asset($company->company_logo) }}" alt="">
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

@endsection
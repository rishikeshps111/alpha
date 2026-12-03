@extends('frontend.layouts.app')

 @section('seo_title', $about->seo_title)
@section('seo_description', $about->seo_description)
@section('seo_keywords', $about->seo_keywords)
@section('content')

    <div class="pages-baner"
        style="background-image: linear-gradient(0deg,rgba(0, 0, 0, 0.64) 0%, rgba(0, 0, 0, 0.59) 100%),url('{{ asset($about->banner_image) }}');">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7">
                    <h1>{{$about->banner_title}}</h1>
                </div>
            </div>
        </div>

    </div>

    <!-- why chgoose us section start -->
    <div class="why-chooseus-area rts-section-gapBottom section-padding">
        <div class="container">
            <div class="row ">
                <div class="col-lg-6 pr--30">
                    <div class="thumbnail-accountent-why-choose about-left">
                        <img src="{{asset('front_assets/images/banner/8.jpg')}}">
                        
                    </div>
                </div>
                <div class="col-lg-6 mt_md--50 mt_sm--50 pb_md--50 pb_sm--40">
                    <div class="why-choose-8-wrapper-content about-us-main-right">
                        <div class="">
                            <h2 class="title  mb-3">{{$about->about_title}}
                            </h2>
                        </div>
                        {!!$about->about_description!!}
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="business-goal-area-2 pb--50">
        <div class="container pt--30">
            <div class="row">
                <div class="col-lg-7">
                    <div class="consultancy-style-one">
                        <div class="title-style-two  left">
                            <span class="bg-content">Who We Are</span>
                            <h2 class="title mb-0">Who We Are
                            </h2>
                        </div>
                        <div class="we-work-content">
                            {!!$about->who_we_are!!}
                        </div>
                        <div class="signle-consultancy mb--30">
                            <div class="icon">
                                <i class="fa-solid fa-box-tissue"></i>
                            </div>
                            <div class="information">
                                <h4 class="title">Our Vision</h4>
                                <p class="disc">
                                   {{$about->vision}}
                                </p>
                            </div>
                        </div>
                        <div class="signle-consultancy">
                            <div class="icon">
                                <i class="fa-solid fa-boxes-stacked"></i>
                            </div>
                            <div class="information">
                                <h4 class="title">Our Mission</h4>
                                <p class="disc">
                                    {{$about->mission}}
                                </p>
                            </div>
                        </div>

                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="thumbnail-business-area-right-two about-right-two">
                        <img src="{{asset('front_assets/images/banner/3.jpg')}}" alt="">
                        
                    </div>
                </div>
            </div>
        </div>
    </div>
    <section class="section-padding bg-light">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">

                        <h3><span class="l-span"></span>Our Core Values<span class="r-span"></span></h3>
                        <p>Built on Trust, Driven by Excellence</p>
                    </div>
                </div>
            </div>
            <div class="row mtop-cs">
                @if(!empty($about->core_values))
                    @foreach($about->core_values as $index => $value)
                        <div class="col-lg-4 mb-3-cs">
                            <div class="core-values-box">
                                <span>{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                <h3>{{ $value['title'] }}</h3>
                                <p>{{ $value['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                @endif
                
            </div>
        </div>

    </section>
    <section class="section-padding ">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">

                        <h3><span class="l-span"></span>Our Services<span class="r-span"></span></h3>
                        <p>Travancore HR Consultancy offers end-to-end recruitment and manpower support services,
                            including</p>
                    </div>
                </div>
                <div class="col-lg-12 mtop-cs">
                    <div class="about-service-img">
                        <img src="{{asset('front_assets/images/banner/4.jpg')}}" alt="">
                    </div>
                </div>
                <div class="col-lg-12">
                    <div class="about-service-container">
                        <div class="about-servicce-inner">
                            <div class="row m-0">
                                @foreach($about->services ?? [] as $service)
                                <div class="col-lg-3 mb-3-cs">
                                    <div class="about-serivce-widget">
                                        <h5>{{ $service }}</h5>
                                    </div>
                                </div>
                                @endforeach                                
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </section>
    <section class="section-padding bg-light">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">

                        <h3><span class="l-span"></span>Industries We Serve<span class="r-span"></span></h3>
                        <p>We support manpower requirements for a broad range of sectors, such as</p>
                    </div>
                </div>
            </div>
            <div class="row mtop-cs">
                <div class="col-lg-5">
                    <div class="we-serve-img">
                        <img src="{{asset('front_assets/images/banner/6.jpg')}}" alt="">
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="we-serve-content">
                        <ul>
                            @foreach($about->industries ?? [] as $industry)
                            <li>{{ $industry }}</li>
                            @endforeach                            
                        </ul>
                    </div>
                </div>
            </div>
        </div>

    </section>
    <section class="section-padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title">
                        <h3><span class="l-span"></span>Why Choose Travancore HR Consultancy<span class="r-span"></span></h3>
                        <p>Your trusted partner in hiring and careers</p>
                    </div>
                </div>
            </div>
            <div class="row mtop-cs">
                @foreach($about->why_choose ?? [] as $item)
                <div class="col-lg-4 mb-3-cs">
                    <div class="tvchr-choose-box">
                        <h3>{{ $item['title'] }}</h3>
                        <hr>
                        <p>{{ $item['desc'] }}</p>
                    </div>
                </div>
                @endforeach                
            </div>
        </div>

    </section>
    <section class="section-padding bg-light">
        <div class="container">

            <div class="row mtop-cs">
                <div class="col-lg-5">
                    <div class="we-serve-img">
                        @if($about->commitment_image)
                        <img src="{{asset($about->commitment_image)}}" alt="">
                        @endif
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="commitment">
                        <h3>Our Commitment</h3>
                        <p>{{$about->commitment}}
                        </p>
                    </div>
                </div>
            </div>
        </div>

    </section>



@endsection
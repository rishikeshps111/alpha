@extends('frontend.layouts.app')
@section('content')

<div class="pages-baner"
    style="background-image: linear-gradient(0deg,rgba(0, 0, 0, 0.64) 0%, rgba(0, 0, 0, 0.59) 100%),url('{{ asset("front_assets/images/banner/8.jpg") }}');">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <h1>Contact Us</h1>
            </div>
        </div>
    </div>

</div>
<div class="rts-contact-area-in-page section-padding">
    <div class="container">
        <div class="row ">
            <div class="col-lg-6">
                <div class="contact-info-area-wrapper-p new">
                    <div class="single-contact-info">
                        <div class="icon">
                            <i class="fa-solid fa-phone"></i>
                        </div>
                        <div class="info-wrapper">
                            <span>Call Us</span>
                            <a href="#">{{$setting->phone_no}}</a>
                        </div>
                    </div>
                    <div class="single-contact-info">
                        <div class="icon">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <div class="info-wrapper">
                            <span>Email Us</span>
                            <a href="#">{{$setting->email_id}}</a>
                        </div>
                    </div>
                    <div class="single-contact-info">
                        <div class="icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <div class="info-wrapper">
                            <span>Location</span>
                            <a href="#">{{$setting->address}}</a>
                        </div>
                    </div>
                </div>
                <div class="contact-form">
                   <!--<iframe width="100%" height="400" style="border:0;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"-->
                   <!--     src="https://www.google.com/maps?q={{ $setting->latitude }},{{ $setting->longitude }}&hl=es;z=14&output=embed">-->
                   <!-- </iframe>-->
                    {{-- @if($setting->map_location)
                        @php
                           $map_url = $setting->map_location;

                            if (preg_match('/@([-0-9.]+),([-0-9.]+)/', $map_url, $matches)) {
                                $lat = $matches[1];
                                $lng = $matches[2];
                                $embedUrl = "https://www.google.com/maps?q={$lat},{$lng}&output=embed";
                            } else {
                                $embedUrl = null; // fallback
                            }
                        @endphp
                        <iframe width="100%" height="400" style="border:0;" loading="lazy" allowfullscreen
                                referrerpolicy="no-referrer-when-downgrade"
                                src="{{ $embedUrl }}">
                        </iframe>
                    @endif  --}}
                    @if($setting->map_location)
                    <iframe width="100%" height="400" style="border:0;" loading="lazy" allowfullscreen
                            referrerpolicy="no-referrer-when-downgrade"
                            src="{{ $setting->map_location }}">
                    </iframe>
                @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="contact-form-p new">
                   @if(session('success'))
                        <div class="alert alert-success mt-2">
                            {{ session('success') }}
                        </div>
                    @endif
                    <form class="form__content" method="post" action="{{ route('contact.store') }}" >
                        @csrf
                        <h4 class="title">Get In Touch</h4>
                        <input name="name" id="name" type="text" placeholder="Your Name" value="{{old('name')}}">
                        <input name="number" id="number" type="number" placeholder="Phone No" value="{{ old('number') }}">
                        <input type="email" name="email" id="email" placeholder="Email" value="{{ old('email') }}">
                        <input type="text" name="subject" id="subject" placeholder="Subject" value="{{ old('subject') }}">
                        <textarea name="message" id="message" placeholder="Message">{{ old('message') }}</textarea>
                        
                        <div class="mb-3">
                            <div class="g-recaptcha" data-sitekey="{{ env('RECAPTCHA_SITE_KEY') }}"></div>
                            @if(session('captcha_error'))
                                <small class="text-danger">{{ session('captcha_error') }}</small>
                            @endif
                        </div>

                        <button class="rts-btn btn-primary" type="submit">Get In Touch</button>
                    </form>

                    
                    <!--<div id="form-messages"></div>-->
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://www.google.com/recaptcha/api.js" async defer></script>


@endsection
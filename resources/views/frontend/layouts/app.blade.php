 @php
$site= \App\Models\SiteSetting::first();
 @endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
   <title>@yield('seo_title', $site->seo_title ?? $site->title ?? 'Travancore HR')</title>
    <meta name="description" content="@yield('seo_description', $site->seo_description)">
    <meta name="keywords" content="@yield('seo_keywords', $site->seo_keywords)">
    
    <link rel="icon" type="image/png" href="{{ asset($site->favicon) }}">
    <link rel="shortcut icon" href="{{ asset($site->favicon) }}" type="image/x-icon">
    <link rel="stylesheet preload" href="{{asset('front_assets/css/plugins/fontawesome.css')}}" as="style">
    <link rel="stylesheet preload" href="{{asset('front_assets/css/plugins/swiper.css')}}" as="style">
    <link rel="stylesheet preload" href="{{asset('front_assets/css/plugins/metismenu.css')}}" as="style">
    <link rel="stylesheet preload" href="{{asset('front_assets/css/plugins/magnifying-popup.css')}}" as="style">
    <link rel="stylesheet preload" href="{{asset('front_assets/css/plugins/odometer.css')}}" as="style">
    <link rel="stylesheet preload" href="{{asset('front_assets/css/vendor/bootstrap.min.css')}}" as="style">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Red+Hat+Display:ital,wght@0,300..900;1,300..900&display=swap"
        rel="stylesheet preload" as="style">
    <link rel="preload" as="image" href="{{asset('front_assets/images/banner/21.webp')}}">
    <link rel="stylesheet preload" href="{{asset('front_assets/css/style.css')}}" as="style">
    <link rel="stylesheet preload" href="{{asset('front_assets/css/custom.css')}}" as="style">
    
    <link rel="stylesheet preload" href="{{asset('front_assets/css/account.css')}}" as="style">
    <link rel="stylesheet preload" href="{{asset('front_assets/css/responsive.css')}}" as="style">

    <!-- Owl carousel -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">


    <!-- FONT AWESOME -->
    <link href="{{asset('front_assets/fontawesome-free-7.0.0-web/css/fontawesome.css')}}" rel="stylesheet" />
    <link href="{{asset('front_assets/fontawesome-free-7.0.0-web/css/brands.css')}}" rel="stylesheet" />
    <link href="{{asset('front_assets/fontawesome-free-7.0.0-web/css/solid.css')}}" rel="stylesheet" />
    <link href="{{asset('front_assets/fontawesome-free-7.0.0-web/css/sharp-thin.css')}}" rel="stylesheet" />
    <link href="{{asset('front_assets/fontawesome-free-7.0.0-web/css/sharp-duotone-thin.css')}}" rel="stylesheet" />
    <style>
        .job-top-box a.btn-circle-cs {
    width: 40px;
    height: 40px;
    background-color: #fff;
    color: #bf9e27;
    border: 1px solid #bf9e27;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
    transition: 0.5s;
    margin-left: auto;
}

.job-top-box a.btn-circle-cs i {
    width: unset;
    height: unset;
    display: unset;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
    background-color: unset;
    color: unset;
}
.job-top-box a.btn-circle-cs:hover{
    background-color: #bf9e27;
    color: var(--color-white);
}

.job-latest h3 a.btn-circle-cs {
    width: 40px;
    height: 40px;
    background-color: #fff;
    color: #bf9e27;
    border: 1px solid #bf9e27;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
    transition: 0.5s;
    margin-left: auto;
}
.job-latest h3 a.btn-circle-cs:hover{
    background-color: #bf9e27;
    color: var(--color-white);
}
.job-latest h3 {
    font-size: 18px;
    margin: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
}
    </style>
</head>

<body class="primary-blue">

   @include('frontend.layouts.header')
    <!-- <section class="home-baner-section">
        <div class="baner-main-img"
            style="background-image: linear-gradient(128deg,rgba(0, 0, 0, 0.24) 0%, rgba(0, 0, 0, 0.12) 100%),url(assets/img/baner/2.jpg);">
            <div class="container">
                <div class="row ">
                    <div class="col-lg-8">
                        <div class="baner-caption-card">
                            <h1>Ready to Find Your Dream Job?
                            </h1>
                            <p>Take the next step in your career journey with JobsPortal. Explore opportunities that match your skills and passions, and land the job you've always wanted!


                            </p>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section> -->
    @yield('content')
    <!-- rts testimonials area end -->

   @include('frontend.layouts.footer')


    <div id="side-bar" class="side-bar header-two" >
        <button class="close-icon-menu" title="Close menu"><i class="far fa-times"></i></button>
        <!-- inner menu area desktop start -->
        
        <!-- mobile menu area start -->
        <div class="mobile-menu d-block d-xl-none">
            <nav class="nav-main mainmenu-nav mt--30">
                <ul class="mainmenu metismenu" id="mobile-menu-active">
                    <li class="main "> <a href="{{route('home')}}">Home</a> </li>
                                        <li class="main "> <a href="{{route('aboutus')}}">About</a> </li>
                                        <li class="main "> <a href="{{route('jobs')}}">Jobs</a> </li>
                                        <li class="main "> <a href="{{route('companies')}}">Companies</a> </li>
                                        <li class="main "> <a href="{{route('categories')}}">Explore Fields</a> </li>
                                        <li class="main "> <a href="{{route('contactus')}}">Contact</a> </li>
                </ul>
            </nav>

            
        </div>
        <!-- mobile menu area end -->
    </div>
    <!-- inner menu area desktop End -->


    <!-- offcanvase search -->
    <div class="search-input-area">
        <div class="container">
            <div class="search-input-inner">
                <div class="input-div">
                    <input class="search-input autocomplete" type="text" placeholder="Search by keyword or #">
                    <button><i class="far fa-search"></i></button>
                </div>
            </div>
        </div>
        <div id="close" class="search-close-icon"><i class="far fa-times"></i></div>
    </div>
    <div id="anywhere-home" class="">
    </div>

    <!-- rtl btn area end -->

    <!-- progress area start -->
 
    <!-- progress area end -->

     <div class="modal fade" id="logout" tabindex="-1" aria-labelledby="logoutLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm ">
            <div class="modal-content">

                <div class="modal-body">
                    <h3 class="logout-title">Are you sure ? </h3>
                </div>
                <div class="logout-modal-footer">
                    <button type="button" data-bs-dismiss="modal">No</button>
                    <button type="button"
                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        Yes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script defer="" src="{{asset('front_assets/js/plugins/jquery.js')}}"></script>

    <script defer="" src="{{asset('front_assets/js/plugins/odometer.js')}}"></script>
    <script defer="" src="{{asset('front_assets/js/plugins/jquery-appear.js')}}"></script>


    <script defer="" src="{{asset('front_assets/js/plugins/gsap.js')}}"></script>
    <script defer="" src="{{asset('front_assets/js/plugins/split-text.js')}}"></script>
    <script defer="" src="{{asset('front_assets/js/plugins/scroll-trigger.js')}}"></script>
    <script defer="" src="{{asset('front_assets/js/plugins/smooth-scroll.js')}}"></script>
    <script defer="" src="{{asset('front_assets/js/plugins/metismenu.js')}}"></script>
    <script defer="" src="{{asset('front_assets/js/plugins/popup.js')}}"></script>

    <script defer="" src="{{asset('front_assets/js/vendor/bootstrap.min.js')}}"></script>
    <script defer="" src="{{asset('front_assets/js/plugins/swiper.js')}}"></script>
    <script defer="" src="{{asset('front_assets/js/plugins/contact.form.js')}}"></script>

    <script defer="" src="{{asset('front_assets/js/main.js')}}"></script>

    <script src="https://ajax.aspnetcdn.com/ajax/jQuery/jquery-3.4.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script> 
    <script>
       $('.company-carousel').owlCarousel({
    stagePadding: 0,
    
    loop: false,
    
    dots: false,
    margin: 10,
    nav: false,
    autoplay: true,
    slideTransition: 'linear',
    autoplayTimeout: 2500,
    autoplaySpeed: 2500,
    autoplayHoverPause: true,
    responsive: {
    0: {
    items: 1
    },
    400: {
    items: 1
    },
    768: {
    items: 3
    },
    1000: {
    items: 4
    },
    1200: {
    items: 5
    }
    }
    });
    $('.city-carousel').owlCarousel({
    stagePadding: 0,
    
    loop: false,
    
    dots: false,
    margin: 10,
    nav: false,
    autoplay: true,
    slideTransition: 'linear',
    autoplayTimeout: 2500,
    autoplaySpeed: 2500,
    autoplayHoverPause: true,
    responsive: {
    0: {
    items: 1
    },
    400: {
    items: 1
    },
    768: {
    items: 3
    },
    1000: {
    items: 4
    },
    1200: {
    items: 4
    }
     
    }
    });
    $('.cat-carousel').owlCarousel({
    stagePadding: 0,
    
    loop: false,
    
    dots: false,
    margin: 10,
    nav: false,
    autoplay: true,
    slideTransition: 'linear',
    autoplayTimeout: 2500,
    autoplaySpeed: 2500,
    autoplayHoverPause: true,
    responsive: {
    0: {
    items: 1
    },
    400: {
    items: 1
    },
    768: {
    items: 3
    },
    1000: {
    items: 6
    },
     
    }
    });
    
      $('.related-carousel').owlCarousel({
            stagePadding: 0,
            loop: true,
            dots: false,
            margin: 10,
            nav: true,
            autoplay: true,
          
            responsive: {
                0: {
                    items: 1
                },
                400: {
                    items: 1
                },
                768: {
                    items: 1
                },
                1000: {
                    items: 1
                },
                1200: {
                    items: 1
                }

            }
        });
    </script>



</body>

</html>
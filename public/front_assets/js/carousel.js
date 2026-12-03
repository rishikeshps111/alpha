
$('.company-carousel').owlCarousel({
    stagePadding: 0,
    loop: true,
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

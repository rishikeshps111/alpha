@extends('frontend.layouts.app')
@section('content')

 <section class="section-padding bg-light-cs-2">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="section-title job-search-title">

                        <h3>Explore Categories</h3>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="search-baner">
                        <form action="{{ route('jobs') }}" method="GET">
                            <div class="row">

                                <div class="col-lg-12">
                                    <div class="search-field">
                                        <i class="fa-solid fa-magnifying-glass"></i>
                                        <input type="text" name="functional_area" class="form-control shadow-none"
                                            placeholder="Search Categories">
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
                @foreach($categories as $cate)
                <div class="col-xl-2 col-lg-3 col-md-6 mb-3-cs">
                    <div class="category-box-main">
                        <a href="{{ route('jobs', ['functional' => $cate->id]) }}">
                             @if(isset($cate->featured_image))
                            <img src="{{asset('uploads/functional_areas/' .$cate->featured_image)}}" alt="">
                            @endif
                            <p>{{$cate->name}}</p>
                        </a>
                    </div>
                </div>
                @endforeach
                
            </div>
        </div>
    </section>


@endsection
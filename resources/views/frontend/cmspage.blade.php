 @extends('frontend.layouts.app')
 @section('seo_title', $cms->seo_title)
@section('seo_description', $cms->seo_description)
@section('seo_keywords', $cms->seo_keywords)
 @section('content')
   <section class="section-padding pages-baner-bg ">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="section-top-baner">
                         <h3>{{$cms->title}}</h3>

                    </div>
                </div>
            </div>
        </div>

    </section>

 <section class="section-padding">
     <div class="container">
         <div class="row justify-content-center">
             <div class="col-lg-11">
                 <div class="cms-container">
                    {!! $cms->content !!}
                 </div>
             </div>
         </div>
     </div>
 </section>

 @endsection
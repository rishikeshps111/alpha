@extends('admin.layouts.app')
@section('content')

<h5>Add New CMS Page</h5>
<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{route('admin.cms.update',$cms->id)}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Page Title <span class="text-danger">*</span>@error('title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="title" value="{{old('title',$cms->title)}}">
                        </div>
                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">Page Content <span class="text-danger">*</span>@error('content') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <textarea class="form-control shadow-none" name="content" id="content">{{old('content',$cms->content)}}</textarea>
                        </div>
                        <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">SEO Title<span class="text-danger">*</span>@error('seo_title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="seo_title" value="{{old('seo_title',$cms->seo_title)}}">
                        </div>
                         <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">SEO Keywords<span class="text-danger">*</span>@error('seo_keywords') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="seo_keywords" value="{{old('seo_keywords',$cms->seo_keywords)}}">
                        </div>

                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">SEO Description<span class="text-danger">*</span>@error('seo_description') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <textarea class="form-control shadow-none" name="seo_description">{{old('seo_description',$cms->seo_description)}}</textarea>
                        </div>                      
                        
                        
                        <div class="col-lg-12">
                            <button type="submit" class="submit-btn">Submit</button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>





</section>


@endsection

@section('scripts')
@include('admin.partials.summernote')
<script>
    initializeAdminSummernote(['#content'], '{{ route('admin.cms.upload-image') }}');
</script>


@endsection
@extends('admin.layouts.app')
@section('content')

<h5>Site Settings</h5>
<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{route('admin.banner-settings.store')}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-lg-6 mb-3 o-f-inp file-input">
                            <label for="">Banner Image<span class="text-danger">*</span>@error('logo') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="file" class="form-control shadow-none" name="banner_image">
                            @if(isset($setting->banner_image))
                                <img src="{{ asset($setting->banner_image) }}">
                            @endif
                        </div>                        
                        <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">Title<span class="text-danger">*</span>@error('title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="title" value="{{old('title',$setting->title)}}">
                        </div>
                         <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">Sub Title<span class="text-danger">*</span>@error('sub_title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="sub_title" value="{{old('sub_title',$setting->sub_title)}}">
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.ckeditor.com/4.21.0/standard/ckeditor.js"></script>
<script>
    CKEDITOR.replace('content');
    CKEDITOR.replace('benefits');
</script>


@endsection
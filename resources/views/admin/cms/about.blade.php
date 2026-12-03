@extends('admin.layouts.app')
@section('content')

<h5>About Us Page</h5>
<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{route('admin.about.update')}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Banner Title <span class="text-danger">*</span>@error('banner_title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="banner_title" value="{{old('banner_title',$about->banner_title)}}">
                        </div>
                         <div class="col-lg-4 mb-3 o-f-inp file-input">
                            <label for="">Banner Image <span class="text-danger">*</span>@error('banner_image') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="file" class="form-control shadow-none" name="banner_image">
                            @if($about->banner_image)
                                <img src="{{asset($about->banner_image)}}"/>
                            @endif
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">About Title <span class="text-danger">*</span>@error('about_title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="about_title" value="{{old('about_title',$about->about_title)}}">
                        </div>

                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">About Description <span class="text-danger">*</span>@error('about_description') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <textarea class="form-control shadow-none" name="about_description" id="about_description">{{old('about_description',$about->about_description)}}</textarea>
                        </div>
                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">Who We Are<span class="text-danger">*</span>@error('who_we_are') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <textarea class="form-control shadow-none" name="who_we_are" id="who_we_are">{{old('who_we_are',$about->who_we_are)}}</textarea>
                        </div>
                         <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">Our Vision<span class="text-danger">*</span>@error('vision') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <textarea class="form-control shadow-none" name="vision">{{old('vision',$about->vision)}}</textarea>
                        </div>

                        <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">Our Mission<span class="text-danger">*</span>@error('mission') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <textarea class="form-control shadow-none" name="mission">{{old('mission',$about->mission)}}</textarea>
                        </div>

                        <hr/>
                        <h5>Core Values</h5>
                        <hr/>

                        <div class="col-lg-12 mb-3 o-f-inp">
                            <div class="card mb-4">
                                <div class="card-header">
                                    Core Values
                                    <button type="button" class="btn btn-sm btn-primary float-end" onclick="addCoreValue()">+ Add</button>
                                </div>
                                <div class="card-body" id="coreValuesWrapper">

                                    @if(!empty($about->core_values))
                                        @foreach($about->core_values as $i => $cv)
                                            <div class="row mb-2 core-value-row">
                                                <div class="col-md-5">
                                                    <input type="text" name="core_values[{{ $i }}][title]"
                                                        class="form-control" value="{{ $cv['title'] }}" placeholder="Enter Title">
                                                </div>
                                                <div class="col-md-5">
                                                    <input type="text" name="core_values[{{ $i }}][desc]"
                                                        class="form-control" value="{{ $cv['desc'] }}" placeholder="Enter Description">
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif

                                </div>
                            </div>
                        </div>

                         <hr/>
                        <h5>Our Services</h5>
                        <hr/>

                        <div class="col-lg-12 mb-3 o-f-inp">
                             <div class="card mb-4">
                                <div class="card-header">
                                    Services
                                    <button type="button" class="btn btn-sm btn-primary float-end" onclick="addService()">+ Add</button>
                                </div>
                                <div class="card-body" id="servicesWrapper">

                                    @if(!empty($about->services))
                                        @foreach($about->services as $i => $service)
                                            <div class="row mb-2">
                                                <div class="col-md-10">
                                                    <input type="text" name="services[]" class="form-control" placeholder="Enter Service"
                                                        value="{{ $service }}">
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif

                                </div>
                            </div>
                        </div>

                        
                         <hr/>
                        <h5>Industries We Serve</h5>
                        <hr/>

                        <div class="col-lg-12 mb-3 o-f-inp">
                            <div class="card mb-4">
                                <div class="card-header">
                                    Industries
                                    <button type="button" class="btn btn-sm btn-primary float-end" onclick="addIndustry()">+ Add</button>
                                </div>
                                <div class="card-body" id="industriesWrapper">

                                    @if(!empty($about->industries))
                                        @foreach($about->industries as $industry)
                                            <div class="row mb-2">
                                                <div class="col-md-10">
                                                    <input type="text" name="industries[]" class="form-control" placeholder="Enter Industries Title"
                                                        value="{{ $industry }}">
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif

                                </div>
                            </div>
                        </div>

                         <hr/>
                        <h5>Why Choose</h5>
                        <hr/>

                        <div class="col-lg-12 mb-3 o-f-inp">
                              <div class="card mb-4">
                                <div class="card-header">
                                    Why Choose Us
                                    <button type="button" class="btn btn-sm btn-primary float-end" onclick="addWhy()">+ Add</button>
                                </div>
                                <div class="card-body" id="whyWrapper">

                                    @if(!empty($about->why_choose))
                                        @foreach($about->why_choose as $i => $item)
                                            <div class="row mb-2">
                                                <div class="col-md-5">
                                                    <input type="text" name="why_choose[{{ $i }}][title]"
                                                        class="form-control" value="{{ $item['title'] }}" placeholder="Enter Title">
                                                </div>
                                                <div class="col-md-5">
                                                    <input type="text" name="why_choose[{{ $i }}][desc]"
                                                        class="form-control" value="{{ $item['desc'] }}" placeholder="Enter Description">
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif

                                </div>
                            </div>
                        </div>

                         <hr/>
                        <h5>Our Commitment</h5>
                        <hr/>

                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">Commitment<span class="text-danger">*</span>@error('commitment') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <textarea class="form-control shadow-none" name="commitment">{{old('commitment',$about->commitment)}}</textarea>
                        </div>

                        <div class="col-lg-12 mb-3 o-f-inp file-input">
                            <label for="">Commitment Image<span class="text-danger">*</span>@error('commitment_image') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="file" class="form-control shadow-none" name="commitment_image"/>
                             @if($about->commitment_image)
                                <img src="{{asset($about->commitment_image)}}"/>
                             @endif
                        </div> 
                        
                        <hr/>
                          <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">SEO Title<span class="text-danger">*</span>@error('seo_title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="seo_title" value="{{old('seo_title',$about->seo_title)}}">
                        </div>
                         <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">SEO Keywords<span class="text-danger">*</span>@error('seo_keywords') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="seo_keywords" value="{{old('seo_keywords',$about->seo_keywords)}}">
                        </div>

                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">SEO Description<span class="text-danger">*</span>@error('seo_description') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <textarea class="form-control shadow-none" name="seo_description">{{old('seo_description',$about->seo_description)}}</textarea>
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
    initializeAdminSummernote([
        '#about_description',
        '#who_we_are'
    ], '{{ route('admin.cms.upload-image') }}');
</script>

<script>

function removeRow(btn){
    btn.closest('.row').remove();
}

function addService(){
    $('#servicesWrapper').append(`
        <div class="row mb-2">
            <div class="col-md-10">
                <input type="text" name="services[]" class="form-control" placeholder="Enter Service">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
            </div>
        </div>
    `);
}

function addIndustry(){
    $('#industriesWrapper').append(`
        <div class="row mb-2">
            <div class="col-md-10">
                <input type="text" name="industries[]" class="form-control" placeholder="Enter Industries Title">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
            </div>
        </div>
    `);
}

function addWhy(){
    let index = $('#whyWrapper .row').length;

    $('#whyWrapper').append(`
        <div class="row mb-2">
            <div class="col-md-5">
                <input type="text" name="why_choose[${index}][title]" class="form-control" placeholder="Enter Title">
            </div>
            <div class="col-md-5">
                <input type="text" name="why_choose[${index}][desc]" class="form-control" placeholder="Enter Description">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
            </div>
        </div>
    `);
}

function addCoreValue(){
    let index = $('#coreValuesWrapper .row').length;

    $('#coreValuesWrapper').append(`
        <div class="row mb-2">
            <div class="col-md-5">
                <input type="text" name="core_values[${index}][title]" class="form-control" placeholder="Enter Title">
            </div>
            <div class="col-md-5">
                <input type="text" name="core_values[${index}][desc]" class="form-control" placeholder="Enter Description">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
            </div>
        </div>
    `);
}

</script>

@endsection
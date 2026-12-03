@extends('admin.layouts.app')
@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
   
    .btn-cs{
        padding:7px 15px !important;
        border-radius:7px ;
        font-size:14px !important;
    }
    .o-f-inp input{
        box-shadow:none !important;
    }
</style>
<h5>Edit Footer</h5>
<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{route('admin.footer.update')}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <h4>General Settings</h4>
                        <hr/>
                        <div class="col-lg-4 mb-3 o-f-inp file-input">
                            <label for="">Logo<span class="text-danger">*</span>@error('logo') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="file" class="form-control shadow-none" name="logo" />
                             @if($footer && $footer->logo)
                                <img src="{{ asset($footer->logo) }}">
                            @endif
                        </div>
                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">About Text @error('about_text') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <textarea class="form-control shadow-none" name="about_text">{{old('about_text',$footer->about_text ?? '')}}</textarea>
                        </div>
                        <div class="col-lg-4 mb-3 o-f-inp ">
                            <label for="">Address @error('address') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" name="address" value="{{old('address',$footer->address ?? '')}}" class="form-control shadow-none"/>
                        </div>
                        <div class="col-lg-4 mb-3 o-f-inp ">
                            <label for="">Email @error('email') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="email" name="email" value="{{old('email',$footer->email ?? '')}}" class="form-control shadow-none"/>
                        </div>
                        
                        <div class="col-lg-4 mb-3 o-f-inp ">
                            <label for="">Phone @error('phone') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" name="phone" value="{{old('phone',$footer->phone ?? '')}}" class="form-control shadow-none"/>
                        </div>
                        
                       <div class="ftr-st">
                            <h4>Quick Links</h4>
                        <div id="links-wrapper" class="o-f-inp">
                            @forelse($links as $link)
                            <div class="mb-2 link-item">
                                <input type="text" name="link_title[]" placeholder="Title" value="{{ $link->title }}" class="form-control d-inline-block w-25">
                                <input type="text" name="link_url[]" placeholder="URL" value="{{ $link->url }}" class="form-control d-inline-block w-50">
                                <button type="button" class="btn btn-danger remove-link">X</button>
                            </div>
                            @empty
                            <div class="mb-2 link-item">
                                <input type="text" name="link_title[]" placeholder="Title" class="form-control d-inline-block w-25">
                                <input type="text" name="link_url[]" placeholder="URL" class="form-control d-inline-block w-50">
                                <button type="button" class="btn btn-danger remove-link">X</button>
                            </div>
                            @endforelse
                        </div>
                        <div class="col-lg-4 mb-3 o-f-inp ">
                            <button type="button" class="btn btn-primary btn-cs" id="add-link">Add Link</button>
                        </div>
                       </div>
                       <div class="ftr-st">
                             <h4>Footer Categories</h4>
                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label>Select Categories to show in Footer <small class="text-danger">add maximum 7 categories only</small></label>
                            <select name="selected_categories[]" id="footer_categories" class="form-control shadow-none" multiple>
                                @foreach($allCategories as $category)
                                    <option value="{{ $category->id }}" 
                                        @if($footer->categories && $footer->categories->contains($category->id)) selected @endif>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                       </div>
                        
                      

                                               
                        <div class="col-lg-12">
                            <button type="submit" class="submit-btn" id="footerSubmit">Submit</button>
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
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('#footer_categories').select2({
        placeholder: "Select categories",
        allowClear: true,
        width: '100%' // ensures it fits the container
    });
});
</script>
<script>
$(document).ready(function() {
    const max = 7;

    $('#footer_categories').on('change', function() {
        const selected = $(this).find('option:selected');

        if (selected.length > max) {
            alert('You can select up to 7 categories only!');
            // Deselect the last selected option
            $(selected[selected.length - 1]).prop('selected', false);
        }
    });

    $('#footerSubmit').on('click', function(e) {
        const selected = $('#footer_categories').find('option:selected');
        if (selected.length > max) {
            e.preventDefault();
            alert('You can select up to 7 categories only!');
        }
    });
});
</script>
<script>
document.getElementById('add-link').addEventListener('click', function(){
    let wrapper = document.getElementById('links-wrapper');
    let div = document.createElement('div');
    div.classList.add('mb-2','link-item');
    div.innerHTML = `<input type="text" name="link_title[]" placeholder="Title" class="form-control d-inline-block w-25">
                     <input type="text" name="link_url[]" placeholder="URL" class="form-control d-inline-block w-50">
                     <button type="button" class="btn btn-danger remove-link">X</button>`;
    wrapper.appendChild(div);
});

document.addEventListener('click', function(e){
    if(e.target.classList.contains('remove-link')){
        e.target.closest('.link-item').remove();
    }
});
</script>

@endsection
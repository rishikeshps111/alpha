@extends('admin.layouts.app')
@section('content')

<style>
.star-rating {
    direction: rtl;
    display: inline-flex;
}

.star-rating input {
    display: none;
}

.star-rating label {
    font-size: 30px;
    color: #ccc;
    cursor: pointer;
}

.star-rating input:checked ~ label {
    color: #ffc107;
}

.star-rating label:hover,
.star-rating label:hover ~ label {
    color: #ffc107;
}
</style>

<h5>Edit Testimonial</h5>
<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{route('admin.testimonials.update',$testi->id)}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">Name Of the Person<span class="text-danger">*</span>@error('question') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="name" value="{{old('name',$testi->name)}}"/>
                        </div>
                          <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">Title<span class="text-danger">*</span>@error('title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="text" class="form-control shadow-none" name="title" value="{{old('title',$testi->title)}}"/>
                        </div>
                        <div class="col-lg-12 mb-3 o-f-inp ">
                            <label for="">Testimonial @error('answer') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <textarea class="form-control shadow-none" name="testimonial" id="asnwer">{{old('testimonial',$testi->testimonial)}}</textarea>
                        </div>
                        
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label class="form-label d-block">Is Active?</label>
                             <div class="flex-check">
                                 <div class="form-check form-check-inline">
                                <input class="" type="radio" name="status" id="status_active" value="Active"
                                    {{ old('status',$testi->status) == 'Active' ? 'checked' : '' }}>
                                <label class="form-check-label" for="status_active">Active</label>
                            </div>

                            <div class="form-check form-check-inline">
                                <input class="" type="radio" name="status" id="status_inactive" value="Inactive"
                                    {{ old('status',$testi->status) == 'Inactive' ? 'checked' : '' }}>
                                <label class="form-check-label" for="status_inactive">Inactive</label>
                            </div>
                             </div>

                            

                            @error('status')
                                <small style="color:red;">{{ $message }}</small>
                            @enderror
                        </div>
                        
                        <div class="col-lg-8 mb-3 o-f-inp">
                            <label>Rating <span class="text-danger">*</span>
                                @error('rating') <small class="text-danger">{{ $message }}</small> @enderror
                            </label>
                        
                            <div class="star-rating">
                                @for($i = 5; $i >= 1; $i--)
                                    <input type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}"
                                        {{ old('rating', $testi->rating) == $i ? 'checked' : '' }}>
                                    <label for="star{{ $i }}">★</label>
                                @endfor
                            </div>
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



@endsection
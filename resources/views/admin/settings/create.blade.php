@extends('admin.layouts.app')
@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<h5>Site Settings</h5>
<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{route('admin.site-settings.store')}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-lg-6 mb-3 o-f-inp file-input">
                            <label for="">Logo<span class="text-danger">*</span>@error('logo') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="file" class="form-control shadow-none" name="logo">
                            @if(isset($setting->logo))
                                <img src="{{ asset($setting->logo) }}">
                            @endif
                        </div>
                        <div class="col-lg-6 mb-3 o-f-inp file-input">
                            <label for="">Favicon <span class="text-danger">*</span>@error('favicon') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input type="file" class="form-control shadow-none" name="favicon">
                             @if(isset($setting->favicon))
                                <img src="{{ asset($setting->favicon) }}">
                            @endif
                        </div>
                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Site Title<span class="text-danger">*</span>@error('site_title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="site_title" value="{{old('site_title',$setting->site_title)}}">
                        </div>
                         <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Phone No<span class="text-danger">*</span>@error('phone_no') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="phone_no" value="{{old('phone_no',$setting->phone_no)}}">
                        </div>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Email Id<span class="text-danger">*</span>@error('email_id') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="email_id" value="{{old('email_id',$setting->email_id)}}">
                        </div> 
                        
                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">Address<span class="text-danger">*</span>@error('address') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="address" value="{{old('address',$setting->address)}}">
                        </div> 

                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">Google Map Location <span class="text-danger">*</span></label>
                            <!--<div id="map" style="height: 400px; width: 100%;"></div>-->

                            <!--<input type="hidden" name="latitude" id="latitude" value="{{ old('latitude', $setting->latitude) }}">-->
                            <!--<input type="hidden" name="longitude" id="longitude" value="{{ old('longitude', $setting->longitude) }}">-->
                            <input type="text" class="form-control shadow-none" name="map_location" value="{{old('map_location',$setting->map_location)}}">
                        </div>

                        <h5>Social Media</h5>
                        <hr/>

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Facebook<span class="text-danger">*</span>@error('facebook') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="facebook" value="{{old('facebook',$setting->facebook)}}">
                        </div> 

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Twitter<span class="text-danger">*</span>@error('twitter') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="twitter" value="{{old('twitter',$setting->twitter)}}">
                        </div> 

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">Instagram<span class="text-danger">*</span>@error('instagram') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="instagram" value="{{old('instagram',$setting->instagram)}}">
                        </div> 

                        <div class="col-lg-4 mb-3 o-f-inp">
                            <label for="">LinkedIn<span class="text-danger">*</span>@error('linkedin') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="linkedin" value="{{old('linkedin',$setting->linkedin)}}">
                        </div> 
                        
                        <hr/>
                        {{--  <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">SEO Title<span class="text-danger">*</span>@error('seo_title') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="seo_title" value="{{old('seo_title',$setting->seo_title)}}">
                        </div>--}}
                         <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">SEO Keywords<span class="text-danger">*</span>@error('seo_keywords') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="seo_keywords" value="{{old('seo_keywords',$setting->seo_keywords)}}">
                        </div>

                        <div class="col-lg-12 mb-3 o-f-inp">
                            <label for="">SEO Description<span class="text-danger">*</span>@error('seo_description') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <textarea class="form-control shadow-none" name="seo_description">{{old('seo_description',$setting->seo_description)}}</textarea>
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
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
    CKEDITOR.replace('content');
    CKEDITOR.replace('benefits');
</script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Default coordinates (fallback to India)
    let lat = parseFloat('{{ old("latitude", $setting->latitude ?? 20.5937) }}');
    let lng = parseFloat('{{ old("longitude", $setting->longitude ?? 78.9629) }}');

    let map = L.map('map').setView([lat, lng], 5);

    // OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    // Marker
    let marker = L.marker([lat, lng], { draggable: true }).addTo(map);

    // Update hidden fields on drag
    marker.on('dragend', function(e) {
        let pos = e.target.getLatLng();
        document.getElementById('latitude').value = pos.lat;
        document.getElementById('longitude').value = pos.lng;
    });

    // Click map to move marker
    map.on('click', function(e) {
        marker.setLatLng(e.latlng);
        document.getElementById('latitude').value = e.latlng.lat;
        document.getElementById('longitude').value = e.latlng.lng;
    });
});
</script>


@endsection
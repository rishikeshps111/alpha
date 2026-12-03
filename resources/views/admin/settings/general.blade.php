@extends('admin.layouts.app')
@section('content')

<h5>General Settings</h5>
<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <form action="{{ route('admin.settings.general.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">

                        <div class="col-lg-6 mb-3 o-f-inp">
                            <label for="">App Name <small class="text-muted">(optional when updating only logos)</small>@error('app_name') <small class="text-danger">{{ $message }}</small> @enderror</label>
                             <input type="text" class="form-control shadow-none" name="app_name" value="{{ old('app_name', $setting?->app_name ?? \App\Models\SiteSetting::first()?->site_title) }}">
                        </div>                        
                        <div class="col-lg-6 mb-3 o-f-inp file-input"><label>Mobile App Logo</label><input id="mobile_logo" type="file" class="form-control shadow-none" name="mobile_logo" accept="image/*"><img id="mobile_logo_preview" src="{{ $setting?->mobile_logo ? asset($setting->mobile_logo) : '' }}" class="mt-2 {{ $setting?->mobile_logo ? '' : 'd-none' }}" style="max-height:100px;max-width:160px"></div>
                        <div class="col-lg-6 mb-3 o-f-inp file-input"><label>Favicon</label><input id="favicon" type="file" class="form-control shadow-none" name="favicon" accept=".ico,image/png"><img id="favicon_preview" src="{{ $setting?->favicon ? asset($setting->favicon) : '' }}" class="mt-2 {{ $setting?->favicon ? '' : 'd-none' }}" style="height:32px;width:32px"></div>

                        <div class="col-lg-6 mb-3 o-f-inp file-input">
                            <label for="">Logo<span class="text-danger">*</span>@error('logo') <small class="text-danger">{{ $message }}</small> @enderror</label>
                            <input id="logo" type="file" class="form-control shadow-none" name="logo" accept="image/*">
                            <img id="logo_preview" src="{{ $setting?->logo ? asset($setting->logo) : '' }}" class="mt-2 {{ $setting?->logo ? '' : 'd-none' }}" style="max-height:130px;max-width:130px">
                        </div>                        
                        
                         <div class="col-md-4 mb-3 o-f-inp">
                            <label>Timezone *</label>
                            <select name="timezone" class="form-control">
                                <option value="Asia/Kolkata" {{ ($setting->timezone ?? '') == 'Asia/Kolkata' ? 'selected' : '' }}>Asia/Kolkata</option>
                                <option value="UTC" {{ ($setting->timezone ?? '') == 'UTC' ? 'selected' : '' }}>UTC</option>
                            </select>
                        </div> 
                        
                         <div class="col-md-4 mb-3 o-f-inp">
                            <label>Language *</label>
                            <select name="language" class="form-control">
                                <option value="en" {{ ($setting->language ?? '') == 'en' ? 'selected' : '' }}>English</option>
                                <option value="hi" {{ ($setting->language ?? '') == 'hi' ? 'selected' : '' }}>Hindi</option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-3 o-f-inp">
                            <label>Notification</label><br>
                            <input type="checkbox" name="notification" value="1"
                                {{ ($setting->notification ?? 1) ? 'checked' : '' }}>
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
    ['logo', 'mobile_logo', 'favicon'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', function () {
            if (!this.files[0]) return;
            var preview = document.getElementById(id + '_preview');
            preview.src = URL.createObjectURL(this.files[0]);
            preview.classList.remove('d-none');
        });
    });
</script>


@endsection

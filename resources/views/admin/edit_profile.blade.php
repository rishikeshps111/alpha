@extends('admin.layouts.app')
@section('title', 'Edit Profile')

@section('content')
<div class="content-card">
    <h3 class="mb-2">Edit Profile</h3>

    <form action="{{ route('admin.profile.update') }}" method="POST" class="row mb-0" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="mb-3 col-lg-3 o-f-inp">
            <label>Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control shadow-none" value="{{ old('name', $user->name) }}">
            @error('name') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-3 o-f-inp">
            <label>Phone No <span class="text-danger">*</span></label>
            <input type="text" name="phone" class="form-control shadow-none" value="{{ old('phone', $user->phone) }}">
            @error('phone') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-3 o-f-inp">
            <label>Email <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control shadow-none" value="{{ old('email', $user->email) }}">
            @error('email') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-3 o-f-inp">
            <label>Password </label>
            <input type="text" name="password" class="form-control shadow-none" value="{{ old('password', $user->show_password) }}">
        </div>

        <div class="mb-3 col-lg-3 o-f-inp file-input">
            <label>Profile Image</label>
            <input type="file" name="profile_image" class="form-control shadow-none">
            @if($user->profile_image)
                <img src="{{asset($user->profile_image)}}"/>
            @endif
        </div>

       
        <div class=" col-lg-12">
            <button type="submit" class="submit-btn">Update</button>
        </div>
    </form>
</div>
@endsection
@extends('admin.layouts.app')
@section('title', 'Admin Profile')

@section('content')
<style>
    table {
        width: 100%;
        border-collapse: collapse;
    }

    td {
        border: 1px solid #333;
        padding: 15px;
        vertical-align: middle;
    }

    .label {
        width: 40%;
        font-weight: bold;
        background: #fafafa;
    }

    .value {
        width: 60%;
    }

    .profile-img {
        text-align: center;
    }

    .profile-img img {
        width: 120px;
        height: 120px;
        object-fit: cover;
        border-radius: 50%;
        border: 2px solid #333;
    }

    .large-box {
        height: 200px;
    }
</style>
<div class="content-card">
    <div class="d-flex justify-content-between align-items-center mb-3">        
        <h3 class="mb-2">Admin Profile</h3>
        <a href="{{ route('admin.edit_profile') }}" class="add-btn">Edit Profile</a>
    </div>
    <table class="table">
        <tr>
            <td class="label w-50">Full Name</td>
            <td class="value w-50">{{$user->name}}</td>
        </tr>
        <tr>
            <td class="label">Email</td>
            <td class="value">{{$user->email}}</td>
        </tr>
        <tr>
            <td class="label">Phone</td>
            <td class="value">{{$user->phone}}</td>
        </tr>
        <tr>
            <td class="label">Profile Image</td>
            <td class="value profile-img">
                @if($user->profile_image)
                <img src="{{asset($user->profile_image)}}" alt="Profile Image">
                @endif
            </td>
        </tr>
    </table>

</div>

@endsection
@extends('admin.layouts.app')

@section('title', 'Edit Staff')

@section('content')
<div class="content-card">
    <h3 class="mb-2">Edit Staff</h3>

    <form action="{{ route('admin.admin-users.update', $adminUser->id) }}" method="POST" class="row mb-0">
        @csrf
        @method('PUT')

        <div class="mb-3 col-lg-3 o-f-inp">
            <label>Name</label>
            <input type="text" name="name" class="form-control shadow-none" value="{{ old('name', $adminUser->name) }}">
            @error('name') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-3 o-f-inp">
            <label>Email</label>
            <input type="email" name="email" class="form-control shadow-none" value="{{ old('email', $adminUser->email) }}">
            @error('email') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-3 o-f-inp">
            <label>Password</label>
            <input type="password" name="password" class="form-control shadow-none">
        </div>

        <!-- <div class="mb-3 col-lg-3 o-f-inp">
            <label>Role</label>
            <select name="role_id" class="form-select shadow-none">
                <option value="">Select Role</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" {{ $adminUser->role_id == $role->id ? 'selected' : '' }}>
                        {{ $role->name }}
                    </option>
                @endforeach
            </select>
            @error('role_id') <small class="text-danger">{{ $message }}</small> @enderror
        </div> -->
        <div class=" col-lg-12">
            <button type="submit" class="submit-btn">Update</button>
        </div>
    </form>
</div>
@endsection
@extends('admin.layouts.app')

@section('title', 'Add Staff')

@section('content')
<div class="content-card">
    <h3 class="mb-2">Add Staff</h3>

    <form action="{{ route('admin.admin-users.store') }}" method="POST" class="row mb-0">
        @csrf

        <div class="mb-3 col-lg-3 o-f-inp">
            <label>Name</label>
            <input type="text" name="name" class="form-control shadow-none" value="{{ old('name') }}">
            @error('name') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-3 o-f-inp">
            <label>Email</label>
            <input type="email" name="email" class="form-control shadow-none" value="{{ old('email') }}">
            @error('email') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3 col-lg-3 o-f-inp">
            <label>Password</label>
            <input type="password" name="password" class="form-control shadow-none">
            @error('password') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <!-- <div class="mb-3 col-lg-3 o-f-inp">
            <label>Role</label>
            <select name="role_id" class="form-select shadow-none">
                <option value="">Select Role</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                @endforeach
            </select>
            @error('role_id') <small class="text-danger">{{ $message }}</small> @enderror
        </div> -->
         <div class=" col-lg-12">
               <button type="submit" class="submit-btn">Save</button>
         </div>

      
    </form>
</div>
@endsection
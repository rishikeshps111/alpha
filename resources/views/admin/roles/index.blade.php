@extends('admin.layouts.app')

@section('title', 'Manage Roles')

@section('content')

<div class="content-card">
    <h3 class="mb-2">Manage Roles</h3>

    <form action="{{ isset($role) ? route('admin.roles.update', $role->id) : route('admin.roles.store') }}" method="POST" class="mb-4">
        @csrf
        @if(isset($role))
            @method('PUT')
        @endif
        <div class="row">
            <div class="col-lg-4 o-f-inp">
                <input type="text" name="name" class="form-control shadow-none" placeholder="Enter Role Name" value="{{ old('name', $role->name ?? '') }}">
                @error('name') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
            <div class="col-lg-3 o-f-inp">
                <input type="text" name="target_users" class="form-control shadow-none" placeholder="Enter Target Users"  value="{{ old('target_users', $role->target_users ?? '') }}">
                @error('target_users') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
            <div class="col-lg-3 o-f-inp">
                <select name="designation_id" class="form-select shadow-none">
                    <option value="">--Designation--</option>
                    @foreach($designations as $designation)
                        <option value="{{ $designation->id }}" {{ (string) old('designation_id', $role->designation_id ?? '') === (string) $designation->id ? 'selected' : '' }}>{{ $designation->name }}</option>
                    @endforeach
                </select>
                @error('designation_id') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
            <div class="col-lg-2 o-f-inp d-flex align-items-center">
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="is_star_above" id="is_star_above" value="1" {{ old('is_star_above', $role->is_star_above ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_star_above">Star & Above</label>
                </div>
            </div>
            <div class="col-lg-2 o-f-inp">
                <select name="access" class="form-select shadow-none">
                    <option value="">--Access--</option>
                    <option value="Yes" {{ old('access', $role->access ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option>
                     <option value="No" {{ old('access', $role->access ?? '') == 'No' ? 'selected' : '' }}>No</option>
                </select>
                @error('target_users') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
            <div class="col-md-2">
                <button type="submit" class="add-btn nowrap mt-2">{{ isset($role) ? 'Update Role' : 'Add Role' }}</button>
            </div>
        </div>
    </form>
    <div class="table-over">
        <table class="table table-bordered">
        <thead>
            <tr>
                <th width="100">ID</th>
                <th>Role Name</th>
                <th>Target Users</th>
                <th>Designation</th>
                <th>Star & Above</th>
                <th>Access</th>
                <th width="150">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($roles as $role)
                <tr>
                    <td>{{ $role->id }}</td>
                    <td>
                        {{ $role->name }}
                        @if($role->isProtected())
                            <span class="badge bg-secondary ms-1">Locked</span>
                        @endif
                    </td>
                    <td>{{$role->target_users ?? '-'}}</td>
                    <td>{{ $role->designation?->name ?? '-' }}</td>
                    <td>{{ $role->is_star_above ? 'Yes' : 'No' }}</td>
                    <td>{{$role->access ?? '-'}}</td>
                    <td>
                        <div class="action-btns">
                        @if($role->isProtected())
                            <span class="text-muted small">Protected</span>
                        @else
                            <a href="{{route('admin.roles.edit',$role->id)}}" class="btn-edit"> <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                            <form action="{{ route('admin.roles.destroy', $role->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-delete" onclick="return confirm('Delete this role?')"><i class="fa-solid fa-trash"
                                                                aria-hidden="true"></i></button>
                            </form>
                        @endif
                        <!-- <button type="button" class="btn-cstm" data-bs-toggle="modal" data-bs-target="#permissionsModal{{ $role->id }}">-->
                        <!--    Permissions-->
                        <!--</button>-->
    
                        <!-- Permissions Modal -->
                        <div class="modal fade" id="permissionsModal{{ $role->id }}" tabindex="-1" aria-labelledby="permissionsModalLabel{{ $role->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('admin.roles.permissions.update', $role->id) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header ">
                                            <h5 class="modal-title" id="permissionsModalLabel{{ $role->id }}">Manage Permissions for {{ $role->name }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="modal-chk-list" >
                                                <ul>
                                                     @foreach($permissions as $permission)
                                                <li>
                                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                                            {{ optional($role->permissions)->contains($permission->id) ? 'checked' : '' }} id="perm{{ $role->id }}_{{ $permission->id }}">
                                                            <label class="" for="perm{{ $role->id }}_{{ $permission->id }}">
                                                                {{ $permission->name }}
                                                            </label>
                                                </li>
                                                    
                                                @endforeach
                                                </ul>
                                               
                                            </div>
                                        </div>
                                        <div class="modal-form-btns">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            <button type="submit" class="btn btn-success">Save Permissions</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">No roles found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    

    {{ $roles->links() }}
</div>
@endsection
@section('scripts')

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


@endsection
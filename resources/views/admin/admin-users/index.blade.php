@extends('admin.layouts.app')

@section('title', 'Manage Staff')

@section('content')
<div class="content-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Manage Staff</h3>
        @if(Auth::guard('admin')->user()->hasPermission('admin_users.create'))
        <a href="{{ route('admin.admin-users.create') }}" class="add-btn">Add New Staff</a>
        @endif
    </div>
    <div class="table-over">
        <table class="table table-bordered">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <!-- <th>Role</th> -->
                <th width="180">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($adminUsers as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <!-- <td>{{ $user->role->name ?? '' }}</td> -->
                    <td>
                         <div class="action-btns">
                               <a href="{{ route('admin.admin-users.edit', $user->id) }}" class="btn-edit"><i
                                                            class="fa-solid fa-pen-to-square"
                                                            aria-hidden="true"></i></a>

                        <form action="{{ route('admin.admin-users.destroy', $user->id) }}" method="POST" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-delete" onclick="return confirm('Delete this admin user?')"><i class="fa-solid fa-trash"
                                                            aria-hidden="true"></i></button>
                        </form>
                         </div>
                      
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center">No admin users found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
        
    </div>

    

    {{ $adminUsers->links() }}
</div>
@endsection
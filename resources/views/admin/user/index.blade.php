@extends('admin.layouts.app')
@section('content')

<div class="pagetitle">
    <h1>Manage User</h1>
    <!--<nav>-->
    <!--    <ol class="breadcrumb">-->
    <!--        <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>-->
    <!--        <li class="breadcrumb-item active">Manage User</li>-->
    <!--    </ol>-->
    <!--</nav>-->
</div>

<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <div class="row mb-0">
                   
                    <div class="col-lg-6">
                         <form method="GET" id="searchForm">
                            <input type="hidden" name="search" value="{{ request('search') }}">
                            <input type="hidden" name="entries" value="{{ request('entries', 10) }}">
                            <div class="row">
                                <div class="col-md-6">
                        <div class="o-f-inp">
                                    <label for="role">Filter by Role</label>
                                    <select name="role" id="role" class="form-select shadow-none">
                                        <option value="">--- Select ---</option>
                                        @foreach($roles as $role)
                                        <option value="{{$role->id}}" {{ (string) request('role') === (string) $role->id ? 'selected' : '' }}>{{$role->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <div class="o-f-inp">
                                        <label for="mobile_login">Filter by Mobile Login</label>
                                        <select name="mobile_login" id="mobile_login" class="form-select shadow-none">
                                            <option value="">All users</option>
                                            <option value="logged_in" @selected(request('mobile_login') === 'logged_in')>Logged in</option>
                                            <option value="not_logged_in" @selected(request('mobile_login') === 'not_logged_in')>Not logged in</option>
                                        </select>
                                    </div>
                                </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="o-f-inp">
                                        <label for="skill_level">Filter by Skill Level</label>
                                        <select name="skill_level" id="skill_level" class="form-select shadow-none">
                                            <option value="">--- Select ---</option>
                                            @foreach($skillLevels as $skillLevel)
                                                <option value="{{ $skillLevel->id }}" {{ (string) request('skill_level') === (string) $skillLevel->id ? 'selected' : '' }}>
                                                    {{ $skillLevel->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        <div class="row mt-3">
                            <div class="col-md-6 o-f-inp">
                                <label for="statusFilter">User Status</label>
                                <select name="status" id="statusFilter" class="form-select shadow-none">
                                    <option value="">All statuses (Active and Inactive)</option>
                                    <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
                                    <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Clear filters</a>
                            </div>
                        </div>
                    </form>
                    </div>
                     <div class="col-lg-6 mb-0 ms-auto ">
                        <div class="top-flex-btns">
                              <a href="{{ route('admin.users.import.page') }}" class="add-btn nowrap ms-2">Import Users </a>
                            <button type="button" class="add-btn nowrap ms-2" data-bs-toggle="modal" data-bs-target="#bulkPasswordModal">
                                Update All Passwords
                            </button>
                             @if(Auth::guard('admin')->user()->hasPermission('users.create'))
                            <a href="{{route('admin.users.create')}}" class="add-btn">Add User</a>
                            @endif
                            <!-- <a href="{{ route('admin.users.export.csv') }}" class="export-btn">
                                Export to CSV
                            </a> -->
                        </div>
                    </div> 
                </div>
                <div class="row mt-3">
                    <div class="col-lg-12">
                        <div class=" table-container">
                            <div class="row justify-content-between">
                                <div class="col-lg-4">
                                    <div class="entry-select">
                                        <p>Showing</p>
                                        <form method="GET" action="{{route('admin.users.index')}}">
                                            <input type="hidden" name="search" value="{{ request('search') }}">
                                            <input type="hidden" name="role" value="{{ request('role') }}">
                                            <input type="hidden" name="skill_level" value="{{ request('skill_level') }}">
                                            <input type="hidden" name="status" value="{{ request('status') }}">
                                            <input type="hidden" name="mobile_login" value="{{ request('mobile_login') }}">
                                            <select name="entries" id="entries" class="form-select shadow-none" onchange="this.form.submit()">
                                                <option value="10" {{ request('entries') == '10' ? 'selected' : '' }}>10</option>
                                                <option value="20" {{ request('entries') == '20' ? 'selected' : '' }}>20</option>
                                                <option value="50" {{ request('entries') == '50' ? 'selected' : '' }}>50</option>
                                            </select>
                                        </form>
                                        <p>Entries</p>
                                    </div>
                                </div>
                                
                                <div class="col-lg-7">
                                    <div class="table-search">
                                        <form method="GET" id="searchForm" class="w-100">
                                            <input type="hidden" name="role" value="{{ request('role') }}">
                                            <input type="hidden" name="skill_level" value="{{ request('skill_level') }}">
                                            <input type="hidden" name="status" value="{{ request('status') }}">
                                            <input type="hidden" name="entries" value="{{ request('entries', 10) }}">
                                            <div class="table-search">
                                                <label for="search">Search by Distributor ID/Name/Mobile</label>
                                                <input type="text" class="form-control shadow-none" name="search" value="{{ request('search') }}" id="searchInput">
                                            </div>
                                        </form>
                                       
                                    </div>
                                </div>

                                
                            </div>
                            <div class="table-over">
                                <table
                                    class="align-middle mb-0 table  tble-cstm table-img-logo  nowrap-th">
                                    <thead>

                                        <tr>
                                            <th class="text-center">SL NO</th>
                                            <th class="text-center">Name</th>
                                            <th class="text-center">Distributor ID </th>
                                            <th class="text-center">Status</th><th class="text-center">Mobile Login</th>
                                            <th class="text-center" aria-sort="{{ request('sort') === 'mobiles' ? (request('direction') === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                                <a class="text-white" href="{{ route('admin.users.index', array_merge(request()->except('page'), ['sort' => 'mobiles', 'direction' => request('sort') === 'mobiles' && request('direction') === 'asc' ? 'desc' : 'asc'])) }}">
                                                    Mobiles <span aria-hidden="true">{{ request('sort') === 'mobiles' ? (request('direction') === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                                </a>
                                            </th>
                                            <th class="text-center">Action</th>

                                        </tr>
                                    </thead>
                                    <tbody id="staffTableBody">
                                         @forelse($user as $item)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                             <td>
                                                {{ $item->name }}
                                                @if($item->isProtected())
                                                    <span class="badge bg-secondary ms-1">Locked</span>
                                                @endif
                                             </td>
                                            <td>{{ $item->distributor_id }}</td> 
                                            <td>{{$item->status}}</td><td>{{ ($item->mobile_session_count ?? 0) > 0 ? 'Logged in' : 'Not logged in' }}</td><td>{{ $item->mobile_device_count ?? 0 }}</td>                                           
                                            <td>
                                                <div class="action-btns">
                                                    @if($item->isProtected())
                                                        <span class="text-muted small">Protected</span>
                                                    @else
                                                        <a href="{{route('admin.users.edit',$item->id)}}" class="btn-edit"> <i
                                                                class="fa-solid fa-pen-to-square"
                                                                aria-hidden="true"></i></a>

                                                        <a href="#!" class="btn-delete" onclick="confirmDelete({{ $item->id }})"> <i class="fa-solid fa-trash"
                                                                aria-hidden="true"></i></a>
                                                        <form id="delete-user-{{ $item->id }}" action="{{route('admin.users.destroy',$item->id)}}" method="POST" style="display: none;">
                                                            @csrf
                                                            @method('DELETE')
                                                        </form>
                                                    @endif

                                                </div>
                                            </td>
                                        </tr>
                                         @empty
                                        <tr>
                                            <td colspan="15">No Records Found</td>
                                        </tr>
                                        @endforelse
                                       
                                    </tbody>
                                </table>
                            </div>
                            <div class="table_bottom">
                                <p>Showing {{ $user->firstItem() }} to {{ $user->lastItem() }} of {{ $user->total() }} entries</p>
                                <div class="table-pagination">
                                    {{ $user->links() }}
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="bulkPasswordModal" tabindex="-1" aria-labelledby="bulkPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('admin.users.bulk-password') }}" method="POST" id="bulkPasswordForm">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bulkPasswordModalLabel">Update Password for All Users</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning small">
                        This replaces the login password for every non-protected user. Protected administrator accounts are excluded.
                    </div>
                    <div class="mb-3">
                        <label for="bulk_password" class="form-label">New password</label>
                        <input type="password" class="form-control" id="bulk_password" name="password" minlength="6" autocomplete="new-password" required>
                    </div>
                    <div class="mb-3">
                        <label for="bulk_password_confirmation" class="form-label">Confirm new password</label>
                        <input type="password" class="form-control" id="bulk_password_confirmation" name="password_confirmation" minlength="6" autocomplete="new-password" required>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="bulkPasswordAcknowledgement" required>
                        <label class="form-check-label" for="bulkPasswordAcknowledgement">I understand this changes every non-protected user's password.</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Update All Passwords</button>
                </div>
            </div>
        </form>
    </div>
</div>


@endsection

@section('scripts')

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    let form = document.getElementById('delete-user-' + id);
                    if (form) {
                        form.submit();
                    } else {
                        Swal.fire('Error', 'Delete form not found!', 'error');
                    }
                }
            });
        }

        $('#bulkPasswordForm').on('submit', function(event) {
            event.preventDefault();
            Swal.fire({
                title: 'Update all user passwords?',
                text: 'Every non-protected user will need the new password to sign in. Protected accounts will not change.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, update all passwords'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });
        });
    </script>
    
<script>
    $(document).ready(function() {
        // Keep the selected ordering when submitting filters or changing page size.
        $('form[method="GET"]').each(function() {
            $('<input>', {type: 'hidden', name: 'sort', value: @json(request('sort'))}).appendTo(this);
            $('<input>', {type: 'hidden', name: 'direction', value: @json(request('direction'))}).appendTo(this);
        });
        function fetchFilteredData() {
            let query = $('#searchInput').val();
            let role = $('#role').val();
            let entries = $('#entries').val();
            let skillLevel = $('#skill_level').val();
            let mobileLogin = $('#mobile_login').val();
            let userStatus = $('#statusFilter').val();
            $('input[name="status"]').val(userStatus);


            $.ajax({
                url: "{{ route('admin.users.index') }}",
                type: "GET",
                data: {
                    search: query,
                    role: role,
                    skill_level: skillLevel,
                    mobile_login: mobileLogin,
                    status: userStatus,
                    entries: entries,
                    sort: @json(request('sort')),
                    direction: @json(request('direction'))
                },
                dataType: "json",
                success: function(data) {
                    let newContent = $(data.html).find("#staffTableBody").html();
                    $("#staffTableBody").html(newContent);
                    $(".table_bottom").html($(data.html).find(".table_bottom").html());
                    $("th[aria-sort]").replaceWith($(data.html).find("th[aria-sort]"));
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error:", status, error);
                }
            });
        }

        $('#searchInput,#role,#skill_level,#mobile_login,#statusFilter').on('keyup change', function() {
            fetchFilteredData();
        });

        $('#entriesSelect').on('change', function() {
            fetchFilteredData();
        });
    });
</script>
    
@endsection



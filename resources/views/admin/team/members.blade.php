@extends('admin.layouts.app')
@section('content')

<div class="pagetitle">
    <h1>Team Members</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
            <li class="breadcrumb-item active">Team Members</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <div class="row">
                    <div class="col-lg-12 ms-auto ">
                        <div class="top-flex-btns">
                            <a href="{{ route('admin.team.addMember',$team->id) }}" class="add-btn">Add Member</a>
                        </div>
                    </div>
                     <form method="GET" id="searchForm">
                        <div class="row">
                            <div class="col-lg-3 mb-3">
                                <div class="o-f-inp">
                                    <label for="">Filter by Role</label>
                                   <select name="role" id="role" class="form-control">
                                        <option value="">Role</option>
                                        @foreach($roles as $role)
                                        <option value="{{$role->id}}">{{$role->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-lg-4">
                                <div class="status-btn-group mt-4">
                            
                                    <a href="{{ request()->fullUrlWithQuery(['status' => 'Active']) }}"
                                       class="btn btn-sm {{ request('status') == 'Active' ? 'btn-success' : 'btn-outline-success' }}">
                                        Active
                                    </a>
                            
                                    <a href="{{ request()->fullUrlWithQuery(['status' => 'Inactive']) }}"
                                       class="btn btn-sm {{ request('status') == 'Inactive' ? 'btn-warning' : 'btn-outline-warning' }}">
                                        Inactive
                                    </a>
                            
                                    <a href="{{ request()->fullUrlWithQuery(['status' => 'BlackList']) }}"
                                       class="btn btn-sm {{ request('status') == 'BlackList' ? 'btn-danger' : 'btn-outline-danger' }}">
                                        Black Listed
                                    </a>
                            
                                    <a href="{{ route('admin.team.members', $team->id) }}"
                                       class="btn btn-sm btn-secondary">
                                        All
                                    </a>
                            
                                </div>
                            </div>
                            
                            <div class="col-lg-2 mb-3">
                                <label>&nbsp;</label>
                                <a href="{{ route('admin.team.members.export', ['id' => $team->id, 'role' => request('role')]) }}" 
                                   class="btn btn-success w-100">
                                    Export
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="row">
                    <div class="col-lg-12">
                        <div class="table-container">
                            <div class="row justify-content-between">
                                <div class="col-lg-4">
                                    <div class="entry-select">
                                        <p>Showing</p>
                                        <form method="GET" action="{{route('admin.team.members',$team->id)}}">
                                            <select name="entries" id="entries" class="form-select shadow-none" onchange="this.form.submit()">
                                                <option value="10" {{ request('entries') == '10' ? 'selected' : '' }}>10</option>
                                                <option value="20" {{ request('entries') == '20' ? 'selected' : '' }}>20</option>
                                                <option value="50" {{ request('entries') == '50' ? 'selected' : '' }}>50</option>
                                            </select>
                                        </form>
                                        <p>Entries</p>
                                    </div>
                                </div>

                                <!-- <div class="col-lg-6">
                                    <div class="table-search">
                                        <form method="GET" id="searchForm" class="w-100">
                                            <div class="table-search">
                                                <label for="search">Search by Name/Phone No/Team Code</label>
                                                <input type="text" class="form-control shadow-none" name="search" value="{{ request('search') }}" id="searchInput">
                                            </div>
                                        </form>
                                    </div>
                                </div> -->
                            </div>
                            <div class="table-over">
                                <table
                                    class="align-middle mb-0 table  tble-cstm table-img-logo  nowrap-th">
                                    <thead>

                                        <tr>
                                            <th class="text-center">SL NO</th>
                                            <th class="text-center">Name</th>
                                            <th class="text-center">Phone No</th>
                                            <th class="text-center">Referred By</th>
                                            <th class="text-center">Position</th>
                                            <th class="text-center">Date of Membership</th>
                                            <th class="text-center">Status</th>
                                            <!--<th class="text-center">H-Order</th>-->

                                        </tr>
                                    </thead>
                                    <tbody id="staffTableBody">
                                        @forelse($members as $item)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                            <td>{{ $item->user->name }}</td>
                                            <td>{{ $item->user->phone }}</td>
                                            <td>{{ $item->referrer->name ?? '-' }}</td>
                                            <td>{{ $item->user->roles->name ?? '' }}</td>
                                            <td>{{ \Carbon\Carbon::parse($item->created_at)->format('d-m-Y') }} </td>
                                            <td>{{ $item->status }}</td>
                                            <!--<td>{{ $item->order_no }}</td>-->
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
                                <p>Showing {{ $members->firstItem() }} to {{ $members->lastItem() }} of {{ $members->total() }} entries</p>
                                <div class="table-pagination">
                                    {{ $members->links() }}
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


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
                let form = document.getElementById('delete-team-' + id);
                if (form) {
                    form.submit();
                } else {
                    Swal.fire('Error', 'Delete form not found!', 'error');
                }
            }
        });
    }
</script>

<script>
    $(document).ready(function() {
        function fetchFilteredData() {
            let query = $('#searchInput').val();
            let role = $('#role').val();
            let entries = $('#entriesSelect').val();


            $.ajax({
                url: "{{ route('admin.team.members',$team->id) }}",
                type: "GET",
                data: {
                    search: query,
                    role: role,
                    entries: entries
                },
                dataType: "json",
                success: function(data) {
                    let newContent = $(data.html).find("#staffTableBody").html();
                    $("#staffTableBody").html(newContent);
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error:", status, error);
                }
            });
        }

        $('#searchInput,#role').on('keyup change', function() {
            fetchFilteredData();
        });

        $('#entriesSelect').on('change', function() {
            fetchFilteredData();
        });
    });
</script>

@endsection
@extends('admin.layouts.app')
@section('content')

<div class="pagetitle">
    <h1>Team Management</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
            <li class="breadcrumb-item active">Team Management</li>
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
                            <a href="{{route('admin.team.create')}}" class="add-btn">Create Team</a>
                        </div>
                    </div>
                    <form method="GET" id="searchForm">
                        @php
                            use Carbon\Carbon;
                        
                            $today = Carbon::today()->format('Y-m-d');
                            $after15Days = Carbon::today()->addDays(15)->format('Y-m-d');
                        @endphp
                        <div class="row">
                             <div class="col-lg-3 mb-3">
                                <div class="o-f-inp">
                                    <label for="">Filter by Team</label>
                                   <select name="team" id="team" class="form-control">
                                        <option value="">--Select--</option>
                                        @foreach($teams as $team)
                                        <option value="{{$team->id}}">{{$team->team_title}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>  
                            
                            <div class="col-md-3 o-f-inp mb-3">
                                <label>Date From</label>
                                <input type="date" name="date_from" id="date_from" class="form-control" value="{{ request('date_from', $today) }}">
                            </div>
                            <div class="col-md-3 o-f-inp mb-3">
                                <label>Date To</label>
                                <input type="date" name="date_to" id="date_to" class="form-control" value="{{ request('date_to',$after15Days) }}">
                            </div>
                            
                            <div class="col-lg-3 mb-3">
                                <div class="o-f-inp">
                                    <label for="">Filter by Status</label>
                                   <select name="status" id="status" class="form-control">
                                        <option value="">Status</option>
                                        <option value="Active">Active</option>
                                        <option value="Inactive">Inactive</option>
                                    </select>
                                </div>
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
                                        <form method="GET" action="{{route('admin.team.index')}}">
                                            <select name="entries" id="entries" class="form-select shadow-none" onchange="this.form.submit()">
                                                <option value="10" {{ request('entries') == '10' ? 'selected' : '' }}>10</option>
                                                <option value="20" {{ request('entries') == '20' ? 'selected' : '' }}>20</option>
                                                <option value="50" {{ request('entries') == '50' ? 'selected' : '' }}>50</option>
                                            </select>
                                        </form>
                                        <p>Entries</p>
                                    </div>
                                </div>

                                <div class="col-lg-6">
                                    <div class="table-search">
                                        <form method="GET" id="searchForm" class="w-100">
                                            <div class="table-search">
                                                <label for="search " class="nowrap">Search by Name/Phone No/Team Code</label>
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
                                            <th class="text-center">Team Code</th>
                                            <th class="text-center">Title</th>
                                            <th class="text-center">Owner</th>
                                            <th class="text-center">Director</th>
                                            <th class="text-center">Total Members</th>
                                            <th class="text-center">Status</th>
                                            <th class="text-center">Created Date</th>
                                            <th class="text-center">Actions</th>

                                        </tr>
                                    </thead>
                                    <tbody id="staffTableBody">
                                        @forelse($teams as $item)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                            <td>{{ $item->team_code }}</td>
                                            <td>{{ $item->team_title }}</td>
                                            <td>{{ $item->owner->name ?? '' }}</td>
                                            <td>{{ $item->director->name ?? '' }}</td>
                                            <td>{{ $item->members()->count() }}</td>
                                            <td>{{ $item->status }}</td>
                                            <td>{{ $item->created_at }}</td>
                                            <td>
                                                <div class="action-btns">
                                                    <a href="{{route('admin.team.edit',$item->id)}}" class="btn-edit"> <i
                                                            class="fa-solid fa-pen-to-square"
                                                            aria-hidden="true"></i></a>

                                                     <a href="#!" class="btn-delete" onclick="confirmDelete({{ $item->id }})"> <i class="fa-solid fa-trash"
                                                            aria-hidden="true"></i></a>
                                                    <form id="delete-team-{{ $item->id }}" action="{{route('admin.team.destroy',$item->id)}}" method="POST" style="display: none;">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>
                                                     <a href="{{route('admin.team.members',$item->id)}}" class="btn btn-sm btn-warning" style="color:#000 !important;"> Members</a>
                                                     <a href="{{ route('admin.team.tracking', ['team_id' => $item->id]) }}" class="btn btn-sm btn-info" style="color:#fff;"> <i class="fa-solid fa-sitemap"></i> Team Tracking </a>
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
                                <p>Showing {{ $teams->firstItem() }} to {{ $teams->lastItem() }} of {{ $teams->total() }} entries</p>
                                <div class="table-pagination">
                                    {{ $teams->links() }}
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
            let team = $('#team').val();
            let date_from = $('#date_from').val();
            let date_to = $('#date_to').val();
            let status = $('#status').val();
            let entries = $('#entriesSelect').val();


            $.ajax({
                url: "{{ route('admin.team.index') }}",
                type: "GET",
                data: {
                    search: query,
                    team:team,
                    date_from:date_from,
                    date_to:date_to,
                    status: status,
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

        $('#searchInput,#date_from,#date_to,#role,#session,#team').on('keyup change', function() {
            fetchFilteredData();
        });

        $('#entriesSelect').on('change', function() {
            fetchFilteredData();
        });
        fetchFilteredData();
    });
</script>

@endsection
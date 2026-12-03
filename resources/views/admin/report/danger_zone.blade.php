@extends('admin.layouts.app')
@section('content')

<div class="pagetitle">
    <h1>Danger Zone Report</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
            <li class="breadcrumb-item active">Danger Zone Report</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                
                <div class="row">
                    <div class="col-lg-12">
                        <div class="table-container">
                            <div class="row justify-content-between">
                                <div class="col-lg-4">
                                    <div class="entry-select">
                                        <p>Showing</p>
                                        <form method="GET" action="{{route('admin.danger_zone.report')}}">
                                            <select name="entries" id="entries" class="form-select shadow-none" onchange="this.form.submit()">
                                                <option value="10" {{ request('entries') == '10' ? 'selected' : '' }}>10</option>
                                                <option value="20" {{ request('entries') == '20' ? 'selected' : '' }}>20</option>
                                                <option value="50" {{ request('entries') == '50' ? 'selected' : '' }}>50</option>
                                            </select>
                                        </form>
                                        <p>Entries</p>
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
                                            <th class="text-center">Level</th>
                                            <th class="text-center">Star & Above</th>
                                            <th class="text-center">Director</th>
                                            <th class="text-center">Upline</th>

                                        </tr>
                                    </thead>
                                    <tbody id="staffTableBody">
                                         @forelse($users as $key => $user)
                                        <tr>
                                            <td>{{ $users->firstItem() + $loop->index }}</td>
                                            <td class="text-center">{{ $user->name ?? '-' }}</td>
                                            <td class="text-center">{{ $user->level->name ?? '-' }}</td>
                                            <td class="text-center">{{ $user->roles->name ?? '-' }}</td>
                                            <td class="text-center"> {{$user->director->name ?? '-'}}</td>
                                            <td class="text-center">
                                                {{ $user->upline->name ?? '-' }}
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
                                <p>Showing {{ $users->firstItem() }} to {{ $users->lastItem() }} of {{ $users->total() }} entries</p>
                                <div class="table-pagination">
                                    {{ $users->links() }}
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
                let form = document.getElementById('delete-sessions-' + id);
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
            let date_from = $('#date_from').val();
            let date_to = $('#date_to').val();
            let role = $('#role').val();
            let session = $('#session').val();
            let entries = $('#entriesSelect').val();


            $.ajax({
                url: "{{ route('admin.danger_zone.report') }}",
                type: "GET",
                data: {
                    search: query,
                    date_from:date_from,
                    date_to:date_to,
                    role: role,
                    session:session,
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

        $('#searchInput,#date_from,#date_to,#role,#session').on('keyup change', function() {
            fetchFilteredData();
        });

        $('#entriesSelect').on('change', function() {
            fetchFilteredData();
        });
        fetchFilteredData();
    });
</script>

@endsection
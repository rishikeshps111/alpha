@extends('admin.layouts.app')
@section('content')

<div class="pagetitle">
    <h1>Manage Levels</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
            <li class="breadcrumb-item active">Manage Levels</li>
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
                            <a href="{{route('admin.levels.create')}}" class="add-btn">Add Level</a>
                        </div>
                    </div>                   
                </div>
                <div class="row">
                    <div class="col-lg-12">
                        <div class="table-container">
                            <div class="row justify-content-between">
                                <div class="col-lg-4">
                                    <div class="entry-select">
                                        <p>Showing</p>
                                       <form method="GET" action="{{route('admin.levels.index')}}">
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
                                                <label for="search">Search by Level Name</label>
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
                                            <th class="text-center">Level Name</th>
                                            <th class="text-center">Percentage</th>
                                            <th class="text-center">Description</th>
                                            <th class="text-center">Action</th>

                                        </tr>
                                    </thead>
                                    <tbody id="staffTableBody">
                                         @forelse($levels as $item)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                             <td>{{ $item->level_name }}</td>
                                            <td>{{ $item->percentage }}%</td>
                                            <td>{{ $item->description }}</td>                                            
                                            <td>
                                                <div class="action-btns">
                                                    <a href="{{route('admin.levels.edit',$item->id)}}" class="btn-edit"> <i
                                                            class="fa-solid fa-pen-to-square"
                                                            aria-hidden="true"></i></a>

                                                    <a href="#!" class="btn-delete" onclick="confirmDelete({{ $item->id }})"> <i class="fa-solid fa-trash"
                                                            aria-hidden="true"></i></a>
                                                    <form id="delete-levels-{{ $item->id }}" action="{{route('admin.levels.destroy',$item->id)}}" method="POST" style="display: none;">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>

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
                                <p>Showing {{ $levels->firstItem() }} to {{ $levels->lastItem() }} of {{ $levels->total() }} entries</p>
                                <div class="table-pagination">
                                    {{ $levels->links() }}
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
                    let form = document.getElementById('delete-levels-' + id);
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
            let entries = $('#entriesSelect').val();


            $.ajax({
                url: "{{ route('admin.levels.index') }}",
                type: "GET",
                data: {
                    search: query,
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

        $('#searchInput').on('keyup change', function() {
            fetchFilteredData();
        });

        $('#entriesSelect').on('change', function() {
            fetchFilteredData();
        });
    });
</script>
    
@endsection



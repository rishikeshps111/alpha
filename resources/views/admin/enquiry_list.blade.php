@extends('admin.layouts.app')
@section('content')

<div class="pagetitle">
    <h1>Enquiry List</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
            <li class="breadcrumb-item active">Enquiry List</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class=" mt-3 table-container">
                            <div class="row justify-content-between">
                                <div class="col-lg-4">
                                    <div class="entry-select">
                                        <p>Showing</p>
                                       <form method="GET" action="{{route('admin.enquiry.list')}}">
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
                                    
                                </div>
                            </div>
                            <div class="table-over">
                                <table
                                    class="align-middle mb-0 table   tble-cstm table-img-logo mt-3 nowrap-th">
                                    <thead>

                                        <tr>
                                            <th class="text-center">SL NO</th>
                                            <th class="text-center">Name</th>
                                            <th class="text-center">Email</th>
                                            <th class="text-center">Phone No</th>
                                            <th class="text-center">Subject</th>
                                            <th class="text-center">Message</th>
                                            <th class="text-center">Action</th>

                                        </tr>
                                    </thead>
                                    <tbody id="staffTableBody">
                                         @forelse($contact as $item)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                             <td>{{ $item->name }}</td>
                                            <td>{{ $item->email }}</td>     
                                             <td>{{ $item->number }}</td>
                                              <td>{{ $item->subject }}</td>
                                               <td>{{ $item->message }}</td>
                                            <td>
                                                <div class="action-btns">

                                                    <a href="#!" class="btn-delete" onclick="confirmDelete({{ $item->id }})"> <i class="fa-solid fa-trash"
                                                            aria-hidden="true"></i></a>
                                                    <form id="delete-enquiry-{{ $item->id }}" action="{{route('admin.enquiry.list.destroy',$item->id)}}" method="POST" style="display: none;">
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
                                <p>Showing {{ $contact->firstItem() }} to {{ $contact->lastItem() }} of {{ $contact->total() }} entries</p>
                                <div class="table-pagination">
                                    {{ $contact->links() }}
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
                    let form = document.getElementById('delete-enquiry-' + id);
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
                url: "{{ route('admin.enquiry.list') }}",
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



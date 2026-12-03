@extends('admin.layouts.app')
@section('content')

<div class="pagetitle">
    <h1>Manage Content Management</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
            <li class="breadcrumb-item active">Manage Content Management</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <div class="row">
                    <div class="col-lg-4 ">
                         <form method="GET" id="searchForm">
                         <div class="o-f-inp">
                                    <label for="">Filter by Media Type</label>
                                    <select name="type" id="type" class="form-select shadow-none">
                                        <option value="">--- Select ---</option>
                                         <option value="video">Video</option>
                                            <option value="document">Document</option>
                                            <option value="link">Link</option>
                                    </select>
                                </div>
                    </form>
                    </div>
                    <div class="col-lg-4 ms-auto ">
                        <div class="top-flex-btns">
                            <a href="{{route('admin.content.create')}}" class="add-btn">Add Content</a>
                        </div>
                    </div>   
                    
                </div>
                <div class="row mt-3">
                    <div class="col-lg-12">
                        <div class="table-container">
                            <div class="row justify-content-between">
                                <div class="col-lg-4">
                                    <div class="entry-select">
                                        <p>Showing</p>
                                       <form method="GET" action="{{route('admin.content.index')}}">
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
                                                <label for="search">Search by Title</label>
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
                                            <th class="text-center">Title</th>
                                            <th class="text-center">Type</th>
                                            <th class="text-center">Action</th>

                                        </tr>
                                    </thead>
                                    <tbody id="staffTableBody">
                                         @forelse($content as $item)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                             <td>{{ $item->title }}</td>
                                            <td>{{ $item->type }}</td>                                            
                                            <td>
                                                <div class="action-btns">
                                                    <a href="{{route('admin.content.edit',$item->id)}}" class="btn-edit"> <i
                                                            class="fa-solid fa-pen-to-square"
                                                            aria-hidden="true"></i></a>

                                                    <a href="#!" class="btn-delete" onclick="confirmDelete({{ $item->id }})"> <i class="fa-solid fa-trash"
                                                            aria-hidden="true"></i></a>
                                                    <form id="delete-content-{{ $item->id }}" action="{{route('admin.content.destroy',$item->id)}}" method="POST" style="display: none;">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>

                                                   <!--<a href="#!" class="btn btn-sm btn-success btn-preview" onclick="previewContent({{ $item->id }}, '{{ $item->type }}', '{{ $item->video_url ?? '' }}', '{{ asset($item->video_file) ?? '' }}', '{{ asset($item->file) ?? '' }}', '{{ $item->link ?? '' }}')">-->
                                                   <!--     <i class="fa-solid fa-eye" aria-hidden="true"></i>-->
                                                   <!-- </a>-->
                                                   <a href="{{ route('admin.content.preview', $item->id) }}" target="_blank" class="btn btn-sm btn-success"> <i class="fa-solid fa-eye"></i></a>
                                                   @if($item->type === 'link')
                                                   <button type="button" class="btn btn-sm btn-info"
                                                       onclick="openViewerModal({{ $item->id }}, @js($item->title))"
                                                       title="View Viewer Logs">
                                                       <i class="fa-solid fa-users"></i>
                                                   </button>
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
                                <p>Showing {{ $content->firstItem() }} to {{ $content->lastItem() }} of {{ $content->total() }} entries</p>
                                <div class="table-pagination">
                                    {{ $content->links() }}
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Content Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="previewBody">
                <!-- Content will be injected here -->
            </div>
        </div>
    </div>
</div>

<!-- Viewer List Modal -->
<div class="modal fade" id="viewerListModal" tabindex="-1" aria-labelledby="viewerListModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewerListModalLabel">Viewer List</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="viewerDateRange" class="form-label small fw-bold">Filter by Date Range:</label>
                        <div class="input-group">
                            <input type="text" id="viewerDateRange" class="form-control form-control-sm" placeholder="Select Date Range" readonly>
                            <button class="btn btn-outline-secondary btn-sm" type="button" id="clearDateRangeBtn">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="viewerListTable" class="table table-striped align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
    <!-- DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <!-- jQuery and DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Moment.js + DateRangePicker -->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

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
                    let form = document.getElementById('delete-content-' + id);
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
            let type = $('#type').val();
            let entries = $('#entriesSelect').val();


            $.ajax({
                url: "{{ route('admin.content.index') }}",
                type: "GET",
                data: {
                    search: query,
                    type:type,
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

        $('#searchInput,#type').on('keyup change', function() {
            fetchFilteredData();
        });

        $('#entriesSelect').on('change', function() {
            fetchFilteredData();
        });
    });
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const previewButtons = document.querySelectorAll('.btn-preview');

    previewButtons.forEach(button => {
        button.addEventListener('click', function () {
            const type = this.getAttribute('data-type');

            // Hide all divs
            document.getElementById('video_upload_div').classList.add('d-none');
            document.getElementById('video_url_div').classList.add('d-none');
            document.getElementById('file_div').classList.add('d-none');
            document.getElementById('link_div').classList.add('d-none');

            // Show the relevant div based on type
            switch (type) {
                case 'document':
                    document.getElementById('file_div').classList.remove('d-none');
                    break;
                case 'video_url':
                    document.getElementById('video_url_div').classList.remove('d-none');
                    break;
                case 'upload_video':
                    document.getElementById('video_upload_div').classList.remove('d-none');
                    break;
                case 'link':
                    document.getElementById('link_div').classList.remove('d-none');
                    break;
            }
        });
    });
});
</script>
<script>
function previewContent(id, type, video_url, video_file, file, link) {
    let contentHtml = '';

    if(type === 'video') {
        // Uploaded video
        if(video_file) {
            contentHtml = `<video width="100%" controls>
                               <source src="${video_file}" type="video/mp4">
                               Your browser does not support the video tag.
                           </video>`;
        }
        // Video URL
        else if(video_url) {
            let embedUrl = video_url.replace("watch?v=", "embed/");
            contentHtml = `<iframe width="100%" height="400" src="${embedUrl}" frameborder="0" allowfullscreen></iframe>`;
        }
    }
    else if(type === 'file') {
        if(file) {
            contentHtml = `<iframe src="${file}" width="100%" height="500px"></iframe>`;
        }
    }
    else if(type === 'link') {
        if(link) {
            contentHtml = `<a href="${link}" target="_blank">${link}</a>`;
        }
    }

    // Inject content into modal and show
    document.getElementById('previewBody').innerHTML = contentHtml;
    let previewModal = new bootstrap.Modal(document.getElementById('previewModal'));
    previewModal.show();
}
</script>

<script>
    let viewerDataTable = null;

    function openViewerModal(contentId, title) {
        const modalTitle = document.getElementById('viewerListModalLabel');
        modalTitle.textContent = 'Viewer List - ' + title;

        // Reset the date filter input when modal opens
        $('#viewerDateRange').val('');

        const modalElement = document.getElementById('viewerListModal');
        const modal = new bootstrap.Modal(modalElement);
        modal.show();

        if ($.fn.DataTable.isDataTable('#viewerListTable')) {
            viewerDataTable.ajax.url(`/admin/content/${contentId}/viewers`).load();
        } else {
            viewerDataTable = $('#viewerListTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: `/admin/content/${contentId}/viewers`,
                    data: function (d) {
                        const val = $('#viewerDateRange').val();
                        if (val && $('#viewerDateRange').data('daterangepicker')) {
                            const picker = $('#viewerDateRange').data('daterangepicker');
                            d.start_date = picker.startDate.format('YYYY-MM-DD');
                            d.end_date = picker.endDate.format('YYYY-MM-DD');
                        }
                    }
                },
                columns: [
                    { data: 'viewer_name', name: 'viewer_name' },
                    { data: 'viewed_at', name: 'viewed_at' }
                ],
                order: [[1, 'desc']], // Default sort by viewed_at descending
                language: {
                    processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>'
                }
            });
        }
    }

    $(document).ready(function() {
        $('#viewerDateRange').daterangepicker({
            autoUpdateInput: false,
            locale: {
                cancelLabel: 'Clear',
                format: 'YYYY-MM-DD'
            }
        });

        $('#viewerDateRange').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('YYYY-MM-DD') + ' to ' + picker.endDate.format('YYYY-MM-DD'));
            if (viewerDataTable) {
                viewerDataTable.ajax.reload();
            }
        });

        $('#viewerDateRange').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
            if (viewerDataTable) {
                viewerDataTable.ajax.reload();
            }
        });

        $('#clearDateRangeBtn').on('click', function() {
            $('#viewerDateRange').val('');
            if (viewerDataTable) {
                viewerDataTable.ajax.reload();
            }
        });
    });
</script>
    
@endsection



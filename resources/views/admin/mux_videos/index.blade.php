@extends('admin.layouts.app')
@section('title', 'Manage Videos')

@section('content')
<div class="pagetitle">
    <h1>Manage Videos</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item active">Manage Videos</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">
    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">

                {{-- Top bar --}}
                <div class="row mb-3">
                    <div class="col-lg-12 ms-auto">
                        <div class="top-flex-btns">
                            <a href="{{ route('admin.mux-videos.create') }}" class="add-btn">
                                <i class="fa-solid fa-plus me-1"></i> Upload Video
                            </a>
                            <button type="button" id="bulkRegenerateBtn" class="btn btn-warning btn-sm ms-2" disabled>
                                <i class="fa-solid fa-rotate me-1"></i> Regenerate Selected URLs
                            </button>
                            <form id="bulkRegenerateAllForm" action="{{ route('admin.mux-videos.bulk-regenerate') }}" method="POST" class="d-inline ms-2">
                                @csrf
                                <button type="submit" class="btn btn-outline-warning btn-sm"
                                    onclick="return confirm('Regenerate playback URLs for ALL ready videos?')">
                                    <i class="fa-solid fa-rotate me-1"></i> Regenerate All URLs
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-12">
                        <div class="table-container">
                            <div class="row justify-content-between mb-2">
                                <div class="col-lg-4">
                                    <div class="entry-select">
                                        <p>Showing</p>
                                        <form method="GET" action="{{ route('admin.mux-videos.index') }}">
                                            <select name="entries" class="form-select shadow-none" onchange="this.form.submit()">
                                                <option value="10" {{ request('entries') == '10' ? 'selected' : '' }}>10</option>
                                                <option value="20" {{ request('entries') == '20' ? 'selected' : '' }}>20</option>
                                                <option value="50" {{ request('entries') == '50' ? 'selected' : '' }}>50</option>
                                            </select>
                                        </form>
                                        <p>Entries</p>
                                    </div>
                                </div>
                                <div class="col-lg-5">
                                    <div class="table-search">
                                        <form method="GET" action="{{ route('admin.mux-videos.index') }}" class="w-100">
                                            <div class="table-search">
                                                <label for="search">Search</label>
                                                <input type="text" class="form-control shadow-none" name="search"
                                                    value="{{ request('search') }}" placeholder="Search by title...">
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            {{-- Bulk regenerate hidden form --}}
                            <form id="bulkRegenerateForm" action="{{ route('admin.mux-videos.bulk-regenerate') }}" method="POST">
                                @csrf
                                <input type="hidden" name="ids" id="selectedIds">

                                <div class="table-over">
                                    <table class="align-middle mb-0 table tble-cstm nowrap-th">
                                        <thead>
                                            <tr>
                                                <th class="text-center">
                                                    <input type="checkbox" id="selectAll">
                                                </th>
                                                <th class="text-center">SL No</th>
                                                <th>Title</th>
                                                <th class="text-center">Display Position</th>
                                                <th class="text-center">Status</th>
                                                <th class="text-center">Token Expires</th>
                                                <th>Public Video URL</th>
                                                <th class="text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($videos as $video)
                                            @php($publicUrl = $video->public_url)
                                            <tr>
                                                <td class="text-center">
                                                    @if($video->isReady())
                                                    <input type="checkbox" class="row-checkbox" value="{{ $video->id }}">
                                                    @endif
                                                </td>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    <strong>{{ $video->title }}</strong>
                                                    @if($video->description)
                                                        <br><small class="text-muted">{{ Str::limit($video->description, 60) }}</small>
                                                    @endif
                                                </td>
                                                <td class="text-center">{{ $video->content?->video_display_position ?? '—' }}</td>
                                                <td class="text-center">
                                                    @if($video->status === 'ready')
                                                        <span class="badge bg-success">Ready</span>
                                                    @elseif($video->status === 'preparing')
                                                        <span class="badge bg-warning text-dark" data-status-id="{{ $video->id }}">Preparing</span>
                                                    @elseif($video->status === 'errored')
                                                        <span class="badge bg-danger">Errored</span>
                                                    @else
                                                        <span class="badge bg-secondary">Pending</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if($video->token_expires_at)
                                                        @if($video->isTokenExpired())
                                                            <span class="text-danger small"><i class="fa-solid fa-triangle-exclamation me-1"></i>Expired</span>
                                                        @else
                                                            <span class="text-success small">{{ $video->token_expires_at->format('d M Y H:i T') }}</span>
                                                        @endif
                                                    @else
                                                        <span class="text-muted small">—</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($publicUrl)
                                                        <a href="{{ $publicUrl }}" target="_blank" class="small d-inline-block mb-1">
                                                            {{ Str::limit($publicUrl, 70) }}
                                                        </a>
                                                    @else
                                                        <span class="text-muted small">Available after video is ready</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <div class="action-btns">
                                                        {{-- View --}}
                                                        @if($video->isReady())
                                                        <a href="{{ route('admin.mux-videos.show', $video->id) }}"
                                                            class="btn-edit" title="View Video">
                                                            <i class="fa-solid fa-play"></i>
                                                        </a>
                                                        @endif

                                                        {{-- Edit --}}
                                                        <a href="{{ route('admin.mux-videos.edit', $video->id) }}"
                                                            class="btn-edit" title="Edit">
                                                            <i class="fa-solid fa-pen-to-square"></i>
                                                        </a>

                                                        {{-- Regenerate URL --}}
                                                        @if($video->isReady())
                                                        <form action="{{ route('admin.mux-videos.regenerate-token', $video->id) }}"
                                                            method="POST" class="d-inline"
                                                            onsubmit="return confirm('Regenerate playback URL for this video?')">
                                                            @csrf
                                                            <button type="submit" class="btn-edit" title="Regenerate URL"
                                                                style="border:none;background:none;cursor:pointer;">
                                                                <i class="fa-solid fa-rotate" style="color:#f39c12;"></i>
                                                            </button>
                                                        </form>
                                                        @endif

                                                        {{-- Copy Public URL --}}
                                                        @if($publicUrl)
                                                        <button type="button" class="btn-edit"
                                                            onclick="copyVideoUrl('{{ $publicUrl }}')" title="Copy Public URL"
                                                            style="border:none;background:none;cursor:pointer;">
                                                            <i class="fa-solid fa-copy" style="color:#16a34a;"></i>
                                                        </button>
                                                        @endif

                                                        {{-- View submitted users --}}
                                                        <button type="button" class="btn-edit"
                                                            onclick="openViewerModal({{ $video->id }}, @js($video->title))"
                                                            title="View Submitted Names"
                                                            style="border:none;background:none;cursor:pointer;">
                                                            <i class="fa-solid fa-users" style="color:#6b7280;"></i>
                                                        </button>

                                                        {{-- Check Status (if preparing) --}}
                                                        @if(in_array($video->status, ['pending','preparing']))
                                                        <button type="button" class="btn-edit check-status-btn"
                                                            data-id="{{ $video->id }}" title="Check Status"
                                                            style="border:none;background:none;cursor:pointer;">
                                                            <i class="fa-solid fa-arrows-rotate" style="color:#3498db;"></i>
                                                        </button>
                                                        @endif

                                                        {{-- Delete --}}
                                                        <a href="#!" class="btn-delete"
                                                            onclick="confirmDelete({{ $video->id }})" title="Delete">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </a>
                                                        <form id="delete-video-{{ $video->id }}"
                                                            action="{{ route('admin.mux-videos.destroy', $video->id) }}"
                                                            method="POST" style="display:none;">
                                                            @csrf
                                                            @method('DELETE')
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="8" class="text-center">No videos found.</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </form>

                            <div class="table_bottom mt-2">
                                <p>
                                    Showing {{ $videos->firstItem() ?? 0 }} to {{ $videos->lastItem() ?? 0 }}
                                    of {{ $videos->total() }} entries
                                </p>
                                <div class="table-pagination">
                                    {{ $videos->links() }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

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
    // Select all checkboxes
    document.getElementById('selectAll').addEventListener('change', function () {
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = this.checked);
        updateBulkBtn();
    });

    document.querySelectorAll('.row-checkbox').forEach(cb => {
        cb.addEventListener('change', updateBulkBtn);
    });

    function updateBulkBtn() {
        const checked = [...document.querySelectorAll('.row-checkbox:checked')];
        document.getElementById('bulkRegenerateBtn').disabled = checked.length === 0;
    }

    document.getElementById('bulkRegenerateBtn').addEventListener('click', function () {
        const ids = [...document.querySelectorAll('.row-checkbox:checked')].map(cb => cb.value);
        if (!ids.length) return;
        if (!confirm('Regenerate playback URLs for ' + ids.length + ' selected video(s)?')) return;
        document.getElementById('selectedIds').value = ids.join(',');
        document.getElementById('bulkRegenerateForm').submit();
    });

    // Check status buttons
    document.querySelectorAll('.check-status-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            btn.disabled = true;
            const icon = btn.querySelector('i');
            icon.classList.add('fa-spin');

            fetch(`/admin/mux-videos/${id}/check-status`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'ready') {
                    location.reload();
                } else {
                    icon.classList.remove('fa-spin');
                    btn.disabled = false;
                    alert('Status: ' + data.status + '. Mux is still processing, please try again shortly.');
                }
            })
            .catch(() => {
                icon.classList.remove('fa-spin');
                btn.disabled = false;
                alert('Unable to check status right now. Please refresh the page and try again.');
            });
        });
    });

    function confirmDelete(id) {
        if (confirm('Are you sure you want to delete this video? This cannot be undone.')) {
            document.getElementById('delete-video-' + id).submit();
        }
    }

    function copyVideoUrl(url) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url)
                .then(() => alert('Public video URL copied.'))
                .catch(() => fallbackCopy(url));
            return;
        }
        fallbackCopy(url);
    }

    function fallbackCopy(url) {
        const input = document.createElement('input');
        input.value = url;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
        alert('Public video URL copied.');
    }

    let viewerDataTable = null;

    function openViewerModal(videoId, title) {
        const modalTitle = document.getElementById('viewerListModalLabel');
        modalTitle.textContent = 'Viewer List - ' + title;

        // Reset the date filter input when modal opens
        $('#viewerDateRange').val('');

        const modalElement = document.getElementById('viewerListModal');
        const modal = new bootstrap.Modal(modalElement);
        modal.show();

        if ($.fn.DataTable.isDataTable('#viewerListTable')) {
            viewerDataTable.ajax.url(`/admin/mux-videos/${videoId}/viewers`).load();
        } else {
            viewerDataTable = $('#viewerListTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: `/admin/mux-videos/${videoId}/viewers`,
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

@extends('admin.layouts.app')

@section('title', 'Banner Management')

@section('content')
    <div class="pagetitle">
        <h1>Banner Management</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active">Banner Management</li>
            </ol>
        </nav>
    </div>

    <section class="section dashboard section-top-padding">
        <div class="row">
            <div class="col-lg-12 mb-3">
                <div class="main-table-container">
                    <form method="GET" action="{{ route('admin.banners.index') }}" class="row g-3 align-items-end mb-3">
                        <div class="col-lg-4">
                            <label>Search By User</label>
                            <input type="text" name="search" class="form-control shadow-none"
                                value="{{ request('search') }}" placeholder="Name or distributor ID">
                        </div>
                        <div class="col-lg-3">
                            <label>Phone Number</label>
                            <input type="text" name="phone" class="form-control shadow-none" value="{{ request('phone') }}"
                                placeholder="Phone number">
                        </div>
                        <div class="col-lg-2">
                            <label>Status</label>
                            <select name="status" class="form-select shadow-none">
                                <option value="">All Status</option>
                                @foreach ($statusOptions as $status)
                                    <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>
                                        {{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-1">
                            <label>Entries</label>
                            <select name="entries" class="form-select shadow-none">
                                <option value="10" {{ request('entries', '10') === '10' ? 'selected' : '' }}>10</option>
                                <option value="20" {{ request('entries') === '20' ? 'selected' : '' }}>20</option>
                                <option value="50" {{ request('entries') === '50' ? 'selected' : '' }}>50</option>
                            </select>
                        </div>
                        <div class="col-lg-2 d-flex gap-2">
                            <button type="submit" class="submit-btn w-100">Filter</button>
                            <a href="{{ route('admin.banners.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
                        </div>
                    </form>

                    <div class="row mb-3">
                        <div class="col-lg-12 d-flex justify-content-between align-items-center">
                            <div id="bulkDeleteSection" style="display: none;" class="d-flex align-items-center gap-2">
                                <span id="selectedCount" class="text-muted">0 items selected</span>
                                <button type="button" class="btn btn-danger" id="bulkDeleteBtn" onclick="confirmBulkDelete()">
                                    <i class="fa-solid fa-trash me-2"></i>Delete Selected
                                </button>
                            </div>
                            <a href="{{ route('admin.banners.create') }}" class="add-btn">Create Banner</a>
                        </div>
                    </div>

                    <div class="table-over">
                        <table class="align-middle mb-0 table tble-cstm nowrap-th">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 40px;">
                                        <input type="checkbox" id="selectAll" title="Select all banners">
                                    </th>
                                    <th class="text-center">Sl. No</th>
                                    <th class="text-center">Name</th>
                                    <th class="text-center">Phone</th>
                                    <th class="text-center">Category</th>
                                    <th class="text-center">Template</th>
                                    <th class="text-center">Banner Posted Date</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">View Banner</th>
                                    <th class="text-center">Change Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($banners as $banner)
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="banner-checkbox" value="{{ $banner->id }}" title="Select this banner">
                                        </td>
                                        <td>{{ $banners->firstItem() + $loop->index }}</td>
                                        <td>
                                            <div>{{ $banner->user_name }}</div>
                                            <small class="text-muted">{{ $banner->distributor_id ?: 'NA' }}</small>
                                        </td>
                                        <td>{{ $banner->user_phone ?: '-' }}</td>
                                        <td>{{ $banner->bannerCategory?->display_name ?? $banner->category }}</td>
                                        <td>{{ $banner->template_name }}</td>
                                        <td>{{ optional($banner->posted_at)->format('d M Y h:i A') ?: '-' }}</td>
                                        <td>
                                            <span
                                                class="badge {{ $banner->status === 'approved' ? 'bg-success' : 'bg-secondary' }}">
                                                {{ ucfirst($banner->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('admin.banners.show', $banner) }}"
                                                class="btn btn-sm btn-primary">View</a>
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.banners.status', $banner) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="search" value="{{ request('search') }}">
                                                <input type="hidden" name="phone" value="{{ request('phone') }}">
                                                <input type="hidden" name="entries" value="{{ request('entries', '10') }}">
                                                <input type="hidden" name="status_filter" value="{{ request('status') }}">
                                                <select name="status" class="form-select form-select-sm shadow-none"
                                                    onchange="this.form.submit()">
                                                    @foreach ($statusOptions as $status)
                                                        <option value="{{ $status }}" {{ $banner->status === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="action-btns text-center">
                                                <a href="#!" class="btn-delete text-danger" onclick="confirmDelete({{ $banner->id }})">
                                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                </a>
                                                <form id="delete-banner-{{ $banner->id }}" action="{{ route('admin.banners.destroy', $banner) }}" method="POST" style="display: none;">
                                                    @csrf
                                                    @method('DELETE')
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center">No banners found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="table_bottom">
                        <p>Showing {{ $banners->firstItem() ?? 0 }} to {{ $banners->lastItem() ?? 0 }} of
                            {{ $banners->total() }} entries</p>
                        <div class="table-pagination">
                            {{ $banners->appends(request()->query())->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        // Handle individual banner delete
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
                    let form = document.getElementById('delete-banner-' + id);
                    if (form) {
                        form.submit();
                    } else {
                        Swal.fire('Error', 'Delete form not found!', 'error');
                    }
                }
            });
        }

        // Handle select all checkboxes
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.banner-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateBulkDeleteUI();
        });

        // Handle individual checkbox changes
        document.querySelectorAll('.banner-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                updateSelectAllState();
                updateBulkDeleteUI();
            });
        });

        // Update select all state
        function updateSelectAllState() {
            const checkboxes = document.querySelectorAll('.banner-checkbox');
            const selectAllCheckbox = document.getElementById('selectAll');
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            const someChecked = Array.from(checkboxes).some(cb => cb.checked);

            selectAllCheckbox.checked = allChecked;
            selectAllCheckbox.indeterminate = someChecked && !allChecked;
        }

        // Update bulk delete UI based on selection
        function updateBulkDeleteUI() {
            const checkboxes = document.querySelectorAll('.banner-checkbox:checked');
            const bulkDeleteSection = document.getElementById('bulkDeleteSection');
            const selectedCount = document.getElementById('selectedCount');

            if (checkboxes.length > 0) {
                selectedCount.textContent = checkboxes.length + ' item' + (checkboxes.length > 1 ? 's' : '') + ' selected';
                bulkDeleteSection.style.display = 'flex';
            } else {
                bulkDeleteSection.style.display = 'none';
            }
        }

        // Handle bulk delete
        function confirmBulkDelete() {
            const checkboxes = document.querySelectorAll('.banner-checkbox:checked');
            const selectedCount = checkboxes.length;

            if (selectedCount === 0) {
                Swal.fire('Error', 'Please select at least one banner to delete!', 'error');
                return;
            }

            Swal.fire({
                title: 'Delete ' + selectedCount + ' Banner' + (selectedCount > 1 ? 's' : '') + '?',
                text: "This action cannot be undone! You are about to permanently delete " + selectedCount + " banner(s).",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete all!',
                didOpen: () => {
                    // Make the text bold for emphasis
                    const html = Swal.getHtmlContainer();
                    if (html) {
                        const textElement = html.querySelector('.swal2-html-container');
                        if (textElement) {
                            textElement.innerHTML = `<p style="font-weight: 500;">This action cannot be undone! You are about to permanently delete <strong>${selectedCount}</strong> banner(s).</p>`;
                        }
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    performBulkDelete(checkboxes);
                }
            });
        }

        // Perform bulk delete
        function performBulkDelete(checkboxes) {
            const ids = Array.from(checkboxes).map(cb => cb.value);

            // Create and submit form
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("admin.banners.bulk-delete") }}';

            // Add CSRF token
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = document.querySelector('meta[name="csrf-token"]').content;
            form.appendChild(csrfInput);

            // Add IDs
            ids.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        }
    </script>
@endsection
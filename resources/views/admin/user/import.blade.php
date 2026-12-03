@extends('admin.layouts.app')
@section('content')

<section class="section dashboard ">

    <div class="row">
        <div class="col-lg-8 mx-auto">

            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Import Users</h5>
                </div>

                <div class="card-body">

                    {{-- Success Message --}}
                    @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                    @endif

                    <div class="mb-4">
                        <h6><strong>Instructions:</strong></h6>
                        <ol class="small text-muted">
                            <li>Download the CSV template file.</li>
                            <li>Open it in Excel or Google Sheets.</li>
                            <li>Fill all required fields correctly.</li>
                            <li>Do not change column names.</li>
                            <li>Save the file as CSV format.</li>
                            <li>Upload the file below and click Import.</li>
                        </ol>
                    </div>

                    {{-- Download Template --}}
                    <div class="mb-3">
                        <a href="{{ route('admin.users.template') }}" class="btn btn-info btn-sm">
                            <i class="fa fa-download me-1"></i> Download CSV Template
                        </a>
                    </div>

                    {{-- Form --}}
                    <form action="{{ route('admin.users.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Upload CSV File <span class="text-danger">*</span></label>
                            <input type="file" name="import_file" class="form-control" accept=".csv" required>

                            @error('import_file')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="alert alert-warning small">
                            Required Columns:
                            <br>
                            <strong>
                                name, distributor_id, phone, whatsapp_no, role, level, star_level, director, upline_id, line, password, status
                            </strong>
                        </div>

                        <button type="submit" class="btn btn-success">
                            Import Users
                        </button>

                        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">
                            Back
                        </a>

                    </form>

                </div>
            </div>

        </div>
    </div>


</section>

@endsection
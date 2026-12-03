@extends('admin.layouts.app')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<h5>Zoom Setting</h5>

<div class="main-table-container">
    
    <form action="{{ route('admin.zoom.settings.store') }}" method="POST" class="row o-f-inp" enctype="multipart/form-data">
        @csrf

        <div class="mb-3 col-lg-6">
            <label>Zoom API Key</label>
            <input type="text" name="zoom_api_key" class="form-control"
                value="{{ $zoom->zoom_api_key ?? '' }}" required>
        </div>

        <!-- Secret -->
        <div class="mb-3 col-lg-6">
            <label>Zoom Secret</label>
            <input type="text" name="zoom_secret" class="form-control"
                value="{{ $zoom->zoom_secret ?? '' }}" required>
        </div>

        <div class="col-lg-12">
            <button type="submit" class="submit-btn">Save</button>
        </div>
    </form>
</div>
@endsection
@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>


@endsection

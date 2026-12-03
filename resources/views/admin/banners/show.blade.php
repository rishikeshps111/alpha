@extends('admin.layouts.app')

@section('title', 'View Banner')

@section('content')
    <div class="pagetitle">
        <h1>View Banner</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.banners.index') }}">Banner Management</a></li>
                <li class="breadcrumb-item active">View Banner</li>
            </ol>
        </nav>
    </div>

    <div class="main-table-container">
        <div class="row gy-4">
            <div class="col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title">Banner Details</h5>
                        <p class="mb-2"><strong>Name:</strong> {{ $banner->user_name }}</p>
                        <p class="mb-2"><strong>Distributor ID:</strong> {{ $banner->distributor_id ?: 'NA' }}</p>
                        <p class="mb-2"><strong>Phone:</strong> {{ $banner->user_phone ?: '-' }}</p>
                        <p class="mb-2"><strong>Category:</strong> {{ $banner->bannerCategory?->display_name ?? $banner->category }}</p>
                        <p class="mb-2"><strong>Template:</strong> {{ $banner->template_name }}</p>
                        @if(!is_null($banner->monthly_income))
                            <p class="mb-2"><strong>Monthly Income:</strong>
                                ₹{{ number_format((float) $banner->monthly_income, 2) }}</p>
                        @endif
                        @if($banner->achievement_month)
                            <p class="mb-2"><strong>Achievement Month:</strong>
                                {{ \Carbon\Carbon::createFromFormat('Y-m', $banner->achievement_month)->format('F Y') }}</p>
                        @endif
                        <p class="mb-3"><strong>Status:</strong> {{ ucfirst($banner->status) }}</p>

                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.banners.download', $banner) }}" class="btn btn-primary">Download
                                Banner</a>
                            <a href="{{ route('admin.banners.index') }}" class="btn btn-outline-secondary">Back</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-body text-center">
                        <img src="{{ asset($banner->generated_banner) }}" alt="Generated Banner" class="img-fluid rounded"
                            style="max-height: 900px; object-fit: contain;">
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
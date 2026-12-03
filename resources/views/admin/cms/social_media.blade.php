@extends('admin.layouts.app')
@section('title', 'Social Media Settings')

@section('content')
<div class="pagetitle">
    <h1>Social Media Settings</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
            <li class="breadcrumb-item active">Social Media Settings</li>
        </ol>
    </nav>
</div>

<section class="section dashboard section-top-padding">
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body pt-4">
                    <h5 class="card-title mb-4">Manage Social Media URLs</h5>

                    <form action="{{ route('admin.cms.social-media.save') }}" method="POST">
                        @csrf

                        <div class="mb-4">
                            <label class="form-label fw-bold">Facebook URL</label>
                            <input type="url" name="facebook_url" value="{{ old('facebook_url', $settings->facebook_url ?? '') }}" class="form-control shadow-none @error('facebook_url') is-invalid @enderror" placeholder="https://facebook.com/profile">
                            @error('facebook_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Enter the full profile URL for your Facebook page.</div>
                        </div>

                        <hr>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Instagram URL</label>
                            <input type="url" name="instagram_url" value="{{ old('instagram_url', $settings->instagram_url ?? '') }}" class="form-control shadow-none @error('instagram_url') is-invalid @enderror" placeholder="https://instagram.com/profile">
                            @error('instagram_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Enter the full profile URL for your Instagram account.</div>
                        </div>

                        <hr>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Threads URL</label>
                            <input type="url" name="threads_url" value="{{ old('threads_url', $settings->threads_url ?? '') }}" class="form-control shadow-none @error('threads_url') is-invalid @enderror" placeholder="https://threads.net/profile">
                            @error('threads_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Enter the full profile URL for your Threads account.</div>
                        </div>

                        <hr>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Telegram URL</label>
                            <input type="url" name="telegram_url" value="{{ old('telegram_url', $settings->telegram_url ?? '') }}" class="form-control shadow-none @error('telegram_url') is-invalid @enderror" placeholder="https://t.me/your-channel">
                            @error('telegram_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Enter the full URL for your Telegram channel or profile.</div>
                        </div>

                        <hr class="mb-4">

                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

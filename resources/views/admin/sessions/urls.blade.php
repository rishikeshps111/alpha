@extends('admin.layouts.app')

@section('title', $showZoomUrls ? 'Session Zoom URLs' : 'Session Link')

@section('content')
    <div class="pagetitle">
        <h1>{{ $showZoomUrls ? 'Session Zoom URLs' : 'Session Link' }}</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.index') }}">Manage {{ $pageLabel }}</a></li>
                <li class="breadcrumb-item active">{{ $showZoomUrls ? 'Session Zoom URLs' : 'Session Link' }}</li>
            </ol>
        </nav>
    </div>

    <section class="section dashboard section-top-padding">
        <div class="row">
            <div class="col-lg-12 mb-3">
                <div class="main-table-container">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                        <div>
                            <h5 class="mb-1">{{ $session->session_name }}</h5>
                            <p class="mb-0 text-muted">
                                {{ \Carbon\Carbon::parse($session->from_time)->format('h:i A') }}
                                -
                                {{ \Carbon\Carbon::parse($session->to_time)->format('h:i A') }}
                            </p>
                        </div>
                        <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
                    </div>

                    <div class="host-zoom-card mb-4">
                        <div class="host-zoom-label">{{ $showZoomUrls ? 'Host Zoom URL' : 'Discussion Session URL' }}</div>
                        @if($showZoomUrls)
                            @if($session->zoom_start_url)
                                <a href="{{ $session->zoom_start_url }}" target="_blank" rel="noopener noreferrer"
                                    class="host-zoom-link">Zoom URL</a>
                            @else
                                <span class="text-muted">Host link not available.</span>
                            @endif
                        @elseif($session->zoom_link)
                            <a href="{{ $session->zoom_link }}" target="_blank" rel="noopener noreferrer"
                                class="host-zoom-link">Zoom URL</a>
                        @else
                            <span class="text-muted">Discussion session link not available.</span>
                        @endif
                    </div>

                    @if($showZoomUrls)
                        <div class="table-over">
                            <table class="align-middle mb-0 table tble-cstm table-img-logo nowrap-th">
                                <thead>
                                    <tr>
                                        <th class="text-center">SL NO</th>
                                        <th>User</th>
                                        <th>Email</th>
                                        <th class="text-center">Zoom URL</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($registrants as $registrant)
                                        <tr>
                                            <td class="text-center">{{ $loop->iteration }}</td>
                                            <td>{{ $registrant->user->name ?? '-' }}</td>
                                            <td>{{ $registrant->email }}</td>
                                            <td class="text-center">
                                                @if($registrant->join_url)
                                                    <a href="{{ $registrant->join_url }}" target="_blank" rel="noopener noreferrer">Zoom
                                                        URL</a>
                                                @else
                                                    <span class="text-muted">Pending</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center">No generated Zoom URLs found for this session.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <style>
        .host-zoom-card {
            padding: 18px 20px;
            border-radius: 14px;
            background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);
            border: 1px solid #fdba74;
        }

        .host-zoom-label {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #9a3412;
            margin-bottom: 8px;
        }

        .host-zoom-link {
            font-size: 18px;
            font-weight: 700;
            color: #c2410c;
            text-decoration: none;
        }

        .host-zoom-link:hover {
            text-decoration: underline;
        }
    </style>
@endsection
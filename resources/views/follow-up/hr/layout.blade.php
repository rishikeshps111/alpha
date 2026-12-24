<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - HR Follow Up</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/custom.css') }}" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
    <style>
        .hr-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            min-height: 54px;
            margin-bottom: 12px;
            padding: 10px 20px;
            border-left: 6px solid #2563eb;
            border-radius: 10px;
            background: #edf3fc;
        }
        .hr-info h3 { margin: 0; color: #193b85; font-size: 20px; font-weight: 700; }
        .hr-info span { color: #e00000; font-size: 18px; font-weight: 700; white-space: nowrap; }
        @media (max-width: 575px) {
            .hr-info { flex-wrap: wrap; padding: 10px 14px; }
            .hr-info span { font-size: 15px; }
        }
    </style>
    @stack('head')
</head>
<body class="bodybg-img">
@php($hr = Auth::guard('follow_up_hr')->user()->loadMissing('user'))
<aside id="sidebar" class="sidebar"><div class="sidebar-blur"><div class="sidebar-cont">
    <div class="app-logo"><a href="{{ route('follow-up.hr.check-now') }}" class="logo d-flex align-items-center"><img src="{{ asset(\App\Models\SiteSetting::first()?->logo ?: 'assets/img/logo.png') }}" alt="Logo"></a></div>
    <ul class="sidebar-nav" id="sidebar-nav">
        <li class="nav-item"><a class="nav-link" data-bs-target="#follow-up-nav" data-bs-toggle="collapse" href="#" aria-expanded="true"><i class="fa-solid fa-user-plus me-2"></i><span>Follow Up</span><i class="bi bi-chevron-down ms-auto"></i></a>
            <ul id="follow-up-nav" class="nav-content collapse show sub-menu" data-bs-parent="#sidebar-nav">
                <li><a href="{{ route('follow-up.hr.check-now') }}" class="{{ request()->routeIs('follow-up.hr.check-now') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Check Now</span></a></li>
                <li><a href="{{ route('follow-up.hr.create-new-id.index') }}" class="{{ request()->routeIs('follow-up.hr.create-new-id.*') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Create New ID</span></a></li>
            </ul>
        </li>
        <li class="nav-item"><a class="nav-link {{ request()->routeIs('follow-up.hr.lines.*', 'follow-up.hr.team-pv.*') ? '' : 'collapsed' }}" data-bs-target="#pv-list-nav" data-bs-toggle="collapse" href="#" aria-expanded="{{ request()->routeIs('follow-up.hr.lines.*', 'follow-up.hr.team-pv.*') ? 'true' : 'false' }}"><i class="fa-solid fa-list-check me-2"></i><span>PV List</span><i class="bi bi-chevron-down ms-auto"></i></a>
            <ul id="pv-list-nav" class="nav-content collapse sub-menu {{ request()->routeIs('follow-up.hr.lines.*', 'follow-up.hr.team-pv.*') ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                <li><a href="{{ route('follow-up.hr.lines.index') }}" class="{{ request()->routeIs('follow-up.hr.lines.*') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Line Settings</span></a></li>
                <li><a href="{{ route('follow-up.hr.team-pv.index') }}" class="{{ request()->routeIs('follow-up.hr.team-pv.*') ? 'active' : '' }}"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Team PV List</span></a></li>
            </ul>
        </li>
        <li class="nav-item"><a class="nav-link {{ request()->routeIs('follow-up.hr.edit*') ? 'active' : 'collapsed' }}" href="{{ route('follow-up.hr.edit') }}"><i class="fa-solid fa-pen-to-square me-1"></i><span>Edit</span></a></li>
        <li class="nav-item"><form method="POST" action="{{ route('follow-up.hr.logout') }}">@csrf<button type="submit" class="nav-link collapsed border-0 bg-transparent w-100 text-start"><i class="fa-solid fa-right-from-bracket me-1"></i><span>Logout</span></button></form></li>
    </ul>
</div></div></aside>
<div class="main-content">
    <div class="topbar"><h5 class="mb-0">@yield('title')</h5><div class="top-right-end">
        @if(Auth::guard('follow_up_admin')->check() && Auth::guard('follow_up_admin')->id() === $hr->follow_up_admin_id && (int) session('follow_up_hr_impersonator') === Auth::guard('follow_up_admin')->id())
            <form method="POST" action="{{ route('follow-up.hr.back-to-admin') }}">@csrf<button type="submit" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i>Back to Admin</button></form>
        @endif
        <form method="POST" action="{{ route('follow-up.hr.logout') }}">@csrf<button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</button></form></div></div>
    <div class="page-content"><section class="section dashboard"><div class="row">
        <div class="col-lg-12"><div class="hr-info"><h3>{{ $hr->user?->name }}</h3><span>Dist ID: {{ $hr->user?->distributor_id }}</span></div></div>
        @yield('content')
    </div></section></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>

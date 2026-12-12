<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Follow Up Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/login.css') }}" rel="stylesheet">
</head>
<body>
<section class="auth-admin-section">
    <div class="auth-admin-left"><img src="{{ asset('assets/img/abg2.jpg') }}" alt=""></div>
    <div class="auth-admin-right"><div class="admin-auth-form">
        @if(\App\Models\SiteSetting::first()?->logo)
            <img src="{{ asset(\App\Models\SiteSetting::first()->logo) }}" alt="">
        @endif
        <form class="form-horizontal login-form" method="POST" action="{{ route('follow-up.login.submit') }}">
            @csrf
            <h3 class="form-title font-green">Admin Login</h3>
            @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
            <div class="form-group mb-3"><input class="form-control form-control-solid" type="text" name="distributor_id" value="{{ old('distributor_id') }}" placeholder="Enter Distributor ID" autocomplete="username" required></div>
            <div class="form-group mb-3"><input class="form-control form-control-solid" type="password" name="passcode" autocomplete="current-password" placeholder="Enter Your Passcode" required></div>
            <div class="form-actions"><button type="submit" class="login-btn">Login</button></div>
        </form>
    </div></div>
</section>
</body>
</html>

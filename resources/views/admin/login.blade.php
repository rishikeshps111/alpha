@php
$site=App\Models\SiteSetting::first();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{asset('css/login.css')}}" rel="stylesheet">
</head>
<body class="">
    <section class="auth-admin-section">
        <div class="auth-admin-left">
            <img src="{{asset('assets/img/abg2.jpg')}}" alt="" >
        </div>
        <div class="auth-admin-right">
            <div class="admin-auth-form">
                 @if($site->logo)
                <img src="{{asset($site->logo)}}" alt="">
                @endif
        <form class="form-horizontal login-form" role="form" novalidate="novalidate" method="POST" action="{{ route('admin.login.submit') }}">
            @csrf
            <h3 class="form-title font-green">Sign In</h3>
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
                                    
            <div class="form-group mb-3">
                <!--ie8, ie9 does not support html5 placeholder, so we just show field title for that-->
                <!--<label class="control-label visible-ie8 visible-ie9">E-Mail Address</label>-->
                <input class="form-control form-control-solid placeholder-no-fix" type="text" autocomplete="off" placeholder="Email Address" name="email" value="">                   
            </div>
            <div class="form-group mb-3">
                <!--ie8, ie9 does not support html5 placeholder, so we just show field title for that-->
                <!--<label class="control-label visible-ie8 visible-ie9">Password</label>-->
                <input class="form-control form-control-solid placeholder-no-fix" type="password" autocomplete="off" placeholder="Enter Your Password" name="password">  
            </div>
            <div class="form-group mb-3">
                  <label class="rememberme check"><input type="checkbox" name="remember">Remember </label>
            </div>
            <div class="form-actions">
                <button type="submit" class="login-btn">Login</button>
             
                    <!-- <a class="forget-password" href="https://www.sharjeelanjum.com/demos/jobsportal-update/admin/password/reset">Forgot Password?</a> -->
            </div>                                
        </form>
        <!-- END LOGIN FORM -->
                
                
            </div>
        </div>
        
    </section>



</body>
</html>
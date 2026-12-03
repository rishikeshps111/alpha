@extends('frontend.layouts.app')
@section('content')

<section class="section-padding bg-light-cs-2">
    <div class="container">
        <div class="row justify-content-center">

            <div class="col-lg-12">
                <div class="authpage">
                    <!-- Bordered Tabs -->
                    <ul class="nav nav-tabs ">

                        <li class="nav-item ps-0 ms-0">
                            <button class="nav-link ms-0 active" data-bs-toggle="tab" data-bs-target="#SignIn">Sign
                                In</button>
                        </li>

                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#SignUp">Sign Up</button>
                        </li>

                    </ul>
                    <div class="tab-content ">

                        <div class="tab-pane fade show active " id="SignIn">
                            <div class="row justify-content-center">
                                <div class="col-lg-5">
                                    <div class="login-section">
                                        <h3>Sign In</h3>
                                        <p>to continue</p>
                                        @if(session('success'))
                                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                                {{ session('success') }}
                                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                            </div>
                                        @endif
                                        
                                        @if ($errors->any())
                                            <div class="alert alert-danger">
                                                <ul class="mb-0">
                                                    @foreach ($errors->all() as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                        <form action="{{ route('signin') }}" method="POST">
                                            @csrf
                                            <div class="row">
                                                <div class="col-lg-12 mb-3">
                                                    <div class="login-field">
                                                        <label for="">Email <span
                                                                class="text-danger">*</span></label>
                                                        <input type="email" name="email" class="form-control shadow-none"
                                                            placeholder="Enter your email" required="">
                                                    </div>
                                                </div>
                                                <div class="col-lg-12 mb-3">
                                                    <div class="login-field">
                                                        <label for="">Password <span
                                                                class="text-danger">*</span></label>
                                                        <input type="number" name="password" class="form-control shadow-none"
                                                            placeholder="Enter your password" required="">
                                                    </div>
                                                </div>

                                                <div class="col-lg-12 mb-3">
                                                    <div class="login-field-bottom">

                                                        <label for="keepSign"><input type="checkbox"
                                                                class="form-check shadow-none" id="keepSign">Keep me
                                                            signed in</label>
                                                        <a href="{{route('forgot_password')}}">Forgot your password?</a>

                                                    </div>

                                                </div>
                                                <div class="col-lg-12 mb-3">
                                                    <button type="submit" class="sign-btn">Sign In</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                    <!-- <div class="auth-benifits">
                                            <ul>
                                                <li><img src="assets/img/i1.png" alt="">Track Medical History</li>
                                                <li><img src="assets/img/i2.png" alt="">Download Reports</li>
                                                <li><img src="assets/img/i3.png" alt="">Appointment Reminders</li>
                                            </ul>
                                        </div> -->
                                </div>
                            </div>

                        </div>
                        <div class="tab-pane fade" id="SignUp">
                            <div class="row justify-content-center">
                                <div class="col-lg-5">
                                    <div class="login-section">
                                        <h3>Sign Up</h3>
                                        <p>to continue</p>
                                        <form action="{{ route('signup') }}" method="POST">
                                            @csrf
                                            <div class="row">
                                                <div class="col-lg-12 mb-3">
                                                    <div class="login-field">
                                                        <label for="">First Name<span
                                                                class="text-danger">*</span></label>
                                                        <input type="text" name="first_name" class="form-control shadow-none"
                                                            placeholder="First Name" required="">
                                                    </div>
                                                </div>
                                                <div class="col-lg-12 mb-3">
                                                    <div class="login-field">
                                                        <label for="">Email <span
                                                                class="text-danger">*</span></label>
                                                        <input type="email" name="email" class="form-control shadow-none"
                                                            placeholder="Email" required="">
                                                    </div>
                                                </div>
                                                <div class="col-lg-12 mb-3">
                                                    <div class="login-field">
                                                        <label for="">Phone number <span
                                                                class="text-danger">*</span></label>
                                                        <input type="number" name="phone_no" class="form-control shadow-none"
                                                            placeholder="Phone number" required="">
                                                    </div>
                                                </div>
                                                <div class="col-lg-12 mb-3">
                                                    <div class="login-field">
                                                        <label for="">Password <span
                                                                class="text-danger">*</span></label>
                                                        <input type="text" name="password" class="form-control shadow-none"
                                                            placeholder="Enter Your Password" required="">
                                                    </div>
                                                </div>
                                                <div class="col-lg-12 mb-3">
                                                    <div class="login-field-bottom">

                                                        <label for="termsAccept"><input type="checkbox"
                                                                class="form-check shadow-none" id="termsAccept">
                                                            I accept the <a href="{{route('cms.page','terms-and-conditions')}}" target="_blank">Terms & Conditions</a> and <a
                                                                href="{{route('privacy.policy')}}" target="_blank">Privacy Policy</a></label>


                                                    </div>

                                                </div>
                                                <div class="col-lg-12 mb-3">
                                                    <!-- <a href="account/profile.html" class="sign-btn">Sign
                                                        Up</a> -->
                                                        <button type="submit" class="sign-btn" >Sign Up</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>

                                </div>
                            </div>
                        </div>


                    </div><!-- End Bordered Tabs -->
                </div>
            </div>

        </div>
    </div>
</section>


@endsection

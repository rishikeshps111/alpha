@extends('frontend.layouts.app')
@section('content')

<section class="section-padding bg-light-cs-2">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5">
                    <div class="login-section">
                        <h3>Forgot Password</h3>
                        <form action="" method="POST">
                            @csrf
                            <div class="row">
                                <div class="col-lg-12 mb-3">
                                    <div class="login-field">
                                        <label for="">Email <span class="text-danger">*</span></label>
                                        <input type="email" name="email" class="form-control shadow-none"
                                            placeholder="Enter your email" required="">
                                    </div>
                                </div>
                           

                               
                                <div class="col-lg-12 mb-3">
                                    <button type="submit" class="sign-btn">Continue</button>
                                    <!--<a href="otp-page.html" class="sign-btn">Continue</a>-->
                                </div>
                            </div>
                        </form>
                    </div>
             
                </div>
            </div>
        </div>
    </section>


@endsection
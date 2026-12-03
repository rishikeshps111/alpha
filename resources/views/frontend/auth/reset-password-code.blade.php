@extends('frontend.layouts.app')
@section('content')

<section class="section-padding bg-light-cs-2">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5">
                    <div class="login-section">
                            <h3>Reset Password</h3>
                            <p>Please enter the 6-digit code sent to your email and set a new password</p>
                        
                            <form action="{{ route('password.resetcode') }}" method="POST">
                                @csrf
                                <input type="hidden" name="email" value="{{ $email }}">
                        
                                <div class="row">
                                    <!-- OTP inputs -->
                                    <div class="col-lg-12 mb-3">
                                        <div class="login-field">
                                            <div class="password-box d-flex gap-2">
                                                @for ($i = 0; $i < 6; $i++)
                                                    <input type="text" class="form-control shadow-none otp-input" maxlength="1" required>
                                                @endfor
                                                <input type="hidden" name="code" class="otp-hidden">
                                            </div>
                                        </div>
                                    </div>
                        
                                    <!-- New Password -->
                                    <div class="col-lg-12 mb-3">
                                        <div class="login-field">
                                            <label>New Password <span class="text-danger">*</span></label>
                                            <input type="password" name="password" class="form-control shadow-none" required>
                                        </div>
                                    </div>
                        
                                    <!-- Confirm Password -->
                                    <div class="col-lg-12 mb-3">
                                        <div class="login-field">
                                            <label>Confirm Password <span class="text-danger">*</span></label>
                                            <input type="password" name="password_confirmation" class="form-control shadow-none" required>
                                        </div>
                                    </div>
                        
                                    <div class="col-lg-12 mb-3">
                                        <button type="submit" class="sign-btn">Reset Password</button>
                                    </div>
                                </div>
                            </form>
                        </div>
             
                </div>
            </div>
        </div>
    </section>
    
 
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>   
<script>
document.addEventListener('DOMContentLoaded', function() {
    const otpInputs = document.querySelectorAll('.otp-input');
    const otpHidden = document.querySelector('.otp-hidden');

    otpInputs.forEach((input, index) => {
        input.addEventListener('input', () => {
            // Move to next input
            if (input.value.length === 1 && index < otpInputs.length - 1) {
                otpInputs[index + 1].focus();
            }

            // Combine values into hidden input
            let code = '';
            otpInputs.forEach(i => code += i.value);
            otpHidden.value = code;
        });

        input.addEventListener('keydown', (e) => {
            if(e.key === "Backspace" && !input.value && index > 0){
                otpInputs[index - 1].focus();
            }
        });
    });
});
</script>
@endsection
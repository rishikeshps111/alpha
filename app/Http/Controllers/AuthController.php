<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Admin;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function auth(){

        return view('frontend.auth.signin');
    }

    public function signup(Request $request)
    {
        // Validation
        $request->validate([
            'first_name' => 'required|string|max:255',
            'email'      => 'required|email|unique:users,email',
            'phone_no'   => 'required|digits:10|unique:users,phone',
            'password'   => 'required|min:6',
        ]);

        $user = User::create([
            'first_name'     => $request->first_name,
            'email'    => $request->email,
            'phone' => $request->phone_no,
            'password' => bcrypt($request->password),
            'show_password' => $request->password,
        ]);
        
         $admin = Admin::first();

            Notification::create([
                'user_id' => $admin->id, 
                'message' => 'New candidate registered: ' . $user->first_name,
            ]);
        
        $to      = $user->email;
        $subject = 'Welcome to Travancore HR – Account Successfully Created';
    
        $message = "
        Dear {$user->first_name},<br><br>
        Welcome to Travancore HR! We’re excited to have you on board.<br><br>
        Your account has been successfully created using the following details:<br>
        <strong>Username:</strong> {$user->email}<br>
        <strong>Password:</strong> {$user->show_password}<br><br>
        You can now log in and start exploring our services:<br>
        <a href='" . route('auth') . "'>Login here</a><br><br>
        Best Regards,<br>
        Travancore HR<br>
        <a href='https://bioessenza.com/travancore/'>https://bioessenza.com/travancore/</a>
        ";
    
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= 'From: Travancore HR <jobportal@bioessenza.com>' . "\r\n";
    
        mail($to, $subject, $message, $headers);


        return redirect()->back()->with('success', 'Registration Successful! Please Login');
    }

    public function signin(Request $request)
    {
        // Validation
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        $remember = $request->has('remember');

        if (Auth::attempt($credentials, $remember)) {
            return redirect()->route('account')->with('success', 'Login successful!');
        }

        return back()->with('error', 'Invalid email or password');
    }
    
    public function forgot_password(){

        return view('frontend.auth.forgot_password');
    }
    
     public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $code = rand(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token' => Hash::make($code),
                'created_at' => Carbon::now()
            ]
        );

        // Send email
        $user=User::where('email',$request->email)->first();
        $to = $request->email;
        $subject = "Password Reset Request";
        $message = "
        Dear {$user->first_name},<br><br>
        We received a request to reset your password for your account.<br>
        Your Verification Code: {$code}<br><br>
        If you did not request a password reset, please ignore this email or contact our support team.<br><br>
        Thanks,<br>
        Travancore HR
        ";
   
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= 'From: Travancore HR <jobportal@bioessenza.com>' . "\r\n";

        mail($to, $subject, $message, $headers);

        return redirect()->route('password.resetform')->with('email', $request->email)->with('success', 'Password reset link sent to your email!');
    }

     public function showResetForm(Request $request) {
        $email = session('email');
        if (!$email) return redirect()->route('password.request');
        return view('frontend.auth.reset-password-code', compact('email'));
    }
    
    public function resetPasswordWithCode(Request $request) {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'code' => 'required',
            'password' => 'required|min:6|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();
        if (!$record || !Hash::check($request->code, $record->token)) {
            return back()->withErrors(['code' => 'Invalid or expired code']);
        }

        $user = User::where('email', $request->email)->first();
        $user->password = bcrypt($request->password);
        $user->show_password = $request->password;
        $user->save();

        // Delete reset record
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();
        
        $to      = $user->email;
        $subject = "Your New Password Details";
    
        $message = "
        Dear {$user->first_name},<br><br>
        Your password has been successfully updated.<br><br>
        Here are your new login details:<br>
        <strong>Email:</strong> {$user->email}<br>
        <strong>New Password:</strong> {$user->show_password}<br><br>
        Best Regards,<br>
        Travancore HR<br>
        <a href='https://bioessenza.com/travancore/'>https://bioessenza.com/travancore/</a>
        ";
    
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: Travancore HR <jobportal@bioessenza.com>" . "\r\n";
    
        mail($to, $subject, $message, $headers);

        return redirect()->route('auth')->with('success', 'Password reset successfully! You can now login.');
    }

    

}

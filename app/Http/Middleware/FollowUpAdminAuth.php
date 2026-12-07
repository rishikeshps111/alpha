<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\FollowUpAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FollowUpAdminAuth
{
    public function handle(Request $request, Closure $next)
    {
        $admin = Auth::guard('follow_up_admin')->user();
        if (! $admin || ! FollowUpAdmin::query()->whereKey($admin->id)->whereHas('user')->exists()) {
            Auth::guard('follow_up_admin')->logout();
            return redirect()->route('follow-up.login');
        }

        return $next($request);
    }
}

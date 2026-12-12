<?php

namespace App\Http\Middleware;

use App\Models\FollowUpHr;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FollowUpHrAuth
{
    public function handle(Request $request, Closure $next)
    {
        $hr = Auth::guard('follow_up_hr')->user();
        if (! $hr || ! FollowUpHr::query()->whereKey($hr->id)->whereHas('user')->whereHas('followUpAdmin')->exists()) {
            Auth::guard('follow_up_hr')->logout();
            return redirect()->route('follow-up.hr.login');
        }

        return $next($request);
    }
}

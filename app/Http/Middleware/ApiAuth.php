<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ApiAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json(['message' => 'Token missing'], 401);
        }

        $tokenHash = hash('sha256', $token);
        $user = null;

        if (Schema::hasTable('user_api_tokens')) {
            $tokenRow = DB::table('user_api_tokens')
                ->where('token', $tokenHash)
                ->first();

            if ($tokenRow) {
                $user = User::find($tokenRow->user_id);

                if ($user) {
                    DB::table('user_api_tokens')
                        ->where('id', $tokenRow->id)
                        ->update(['last_used_at' => now()]);

                    $request->attributes->set('api_token_source', 'table');
                    $request->attributes->set('api_token_hash', $tokenHash);
                }
            }
        }

        if (! $user) {
            $user = User::where('api_token', $tokenHash)->first();

            if ($user) {
                $request->attributes->set('api_token_source', 'legacy');
                $request->attributes->set('api_token_hash', $tokenHash);
            }
        }

        if (!$user) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        if (!in_array((string) $user->status, ['Active', 'active'], true)) {
            return response()->json(['status' => false, 'message' => 'Your account is inactive. Please contact admin.'], 403);
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}

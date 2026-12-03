<?php

namespace App\Http\Middleware;

use App\Models\RegistrationGuestSession;
use Closure;
use Illuminate\Http\Request;

class RegistrationGuestAccess
{
    public function handle(Request $request, Closure $next, string $mode = 'required')
    {
        $body = $request->isJson() ? $request->json()->all() : $request->request->all();
        $token = $request->bearerToken() ?? $request->header('X-Registration-Visit') ?? ($body['visit_token'] ?? null);
        if ($token === null && $mode === 'optional') {
            $response = $next($request);
            $response->headers->set('Cache-Control', 'private, no-store');
            return $response;
        }

        $session = is_string($token) && preg_match('/^[a-zA-Z0-9]{64}$/D', $token)
            ? RegistrationGuestSession::where('token_hash', hash('sha256', $token))->first()
            : null;
        if (!$session?->usable()) {
            return response()->json([
                'code' => 'UNAUTHENTICATED',
                'message' => 'Start or resume a registration visit and send its visit token.',
            ], 401)->header('Cache-Control', 'private, no-store');
        }

        $request->attributes->set('registration_guest', $session);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}

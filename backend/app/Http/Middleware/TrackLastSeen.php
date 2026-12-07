<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AuthController;
use App\Models\LoginLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps login_logs.last_seen_at fresh (at most once a minute) so we know when a
 * user went offline even if they just closed the browser instead of logging out.
 */
class TrackLastSeen
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->hasSession()) {
            $session = $request->session();
            $id = $session->get('login_log_id');

            if (! $id) {
                // Signed in via "remember me" cookie: start a new online period.
                AuthController::startLoginLog($request);
            } elseif (time() - (int) $session->get('login_log_seen', 0) >= 60) {
                LoginLog::whereKey($id)->whereNull('logout_at')->update(['last_seen_at' => now()]);
                $session->put('login_log_seen', time());
            }
        }

        return $next($request);
    }
}

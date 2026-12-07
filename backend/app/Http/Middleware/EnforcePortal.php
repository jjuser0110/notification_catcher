<?php

namespace App\Http\Middleware;

use App\Support\Portal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps each hostname to its own job (config/hpay.php):
 *   web pages  – only on the staff and agent portals (other hosts redirect to the agent portal)
 *   /api/*     – never on the staff or agent portals
 *   signed-in  – a user whose role doesn't belong to this portal is signed out
 */
class EnforcePortal
{
    public function handle(Request $request, Closure $next, string $group = 'web'): Response
    {
        if (! Portal::enabled()) {
            return $next($request);
        }

        $portal = Portal::current($request);

        if ($group === 'api') {
            abort_if(in_array($portal, [Portal::STAFF, Portal::AGENT], true), 404);

            return $next($request);
        }

        // Web routes.
        abort_if($portal === Portal::API, 404);

        if ($portal === null) {
            $agent = Portal::url(Portal::AGENT, $request->getRequestUri());
            abort_unless($agent, 404);

            return redirect()->away($agent);
        }

        if (($user = $request->user()) && ! Portal::allows($user->role, $request)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'username' => __('This account cannot sign in here.'),
            ]);
        }

        return $next($request);
    }
}

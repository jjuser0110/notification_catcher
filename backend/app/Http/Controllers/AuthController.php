<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use App\Services\Activity;
use App\Support\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Only active users may sign in, and only on the portal for their role
        // (staff portal: superadmin/admin/staff; agent portal: customer/merchant).
        $credentials['is_active'] = 1;
        if ($roles = Portal::roles($request)) {
            $credentials[] = fn ($query) => $query->whereIn('role', $roles);
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = $request->user();
            $user->forceFill(['last_login_at' => now()])->save();
            self::startLoginLog($request);
            Activity::log('login', 'Signed in', $user, null, $user);

            return redirect()->intended('/');
        }

        Activity::log('login_failed', 'Failed sign-in for username "'.mb_substr($request->input('username'), 0, 100).'"'
            .(($portal = Portal::current($request)) ? ' on the '.$portal.' portal' : ''));

        return back()->withErrors([
            'username' => 'The username or password is incorrect, or the account is disabled.',
        ])->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($id = $request->session()->get('login_log_id')) {
            LoginLog::whereKey($id)->whereNull('logout_at')
                ->update(['logout_at' => now(), 'last_seen_at' => now(), 'logout_type' => 'logout']);
        }
        if ($user) {
            Activity::log('logout', 'Signed out', $user, null, $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /** Open a login_logs row for this session (also used for "remember me" re-logins). */
    public static function startLoginLog(Request $request): void
    {
        $log = LoginLog::create([
            'user_id' => $request->user()->id,
            'login_at' => now(),
            'last_seen_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);
        $request->session()->put('login_log_id', $log->id);
        $request->session()->put('login_log_seen', time());
    }
}

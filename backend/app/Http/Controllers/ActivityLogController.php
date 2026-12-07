<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LoginLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Management → Activities Log: every action, plus login (online/offline) sessions. */
class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'login' ? 'login' : 'activity';
        $q = trim((string) $request->query('q'));
        $date = $request->query('date');

        if ($tab === 'login') {
            $query = LoginLog::with('user')->latest('login_at');
            if ($q !== '') {
                $query->whereHas('user', fn ($u) => $u->where('username', 'like', "%{$q}%"));
            }
            if ($date) {
                $query->whereBetween('login_at', dayRange($date));
            }
            if ($request->query('online')) {
                $query->whereNull('logout_at')
                    ->where('last_seen_at', '>', now()->subMinutes((int) config('session.lifetime', 120)));
            }
            $rows = $query->paginate(20)->withQueryString();
        } else {
            $query = ActivityLog::with('user')->latest('id');
            if ($q !== '') {
                $query->where(fn ($w) => $w->where('description', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$q}%")));
            }
            if ($date) {
                $query->whereBetween('created_at', dayRange($date));
            }
            if ($action = $request->query('action')) {
                $query->where('action', $action);
            }
            if ($subject = $request->query('subject')) {
                $query->where('subject_type', $subject);
            }
            $rows = $query->paginate(20)->withQueryString();
        }

        return view('activity.index', [
            'tab' => $tab,
            'rows' => $rows,
            'actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action'),
            'subjects' => ActivityLog::query()->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type'),
            'onlineNow' => LoginLog::whereNull('logout_at')
                ->where('last_seen_at', '>', now()->subMinutes((int) config('session.lifetime', 120)))
                ->distinct('user_id')->count('user_id'),
        ]);
    }
}

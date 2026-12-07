<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginLog extends Model
{
    protected $fillable = [
        'user_id', 'login_at', 'last_seen_at', 'logout_at', 'logout_type', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['login_at' => 'datetime', 'last_seen_at' => 'datetime', 'logout_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Online = not logged out and active within the session lifetime. */
    public function isOnline(): bool
    {
        if ($this->logout_at) {
            return false;
        }
        $lifetime = (int) config('session.lifetime', 120);

        return ($this->last_seen_at ?? $this->login_at)->gt(now()->subMinutes($lifetime));
    }

    /** When the user went offline: logout time, or last activity if the session expired. */
    public function offlineAt(): ?CarbonInterface
    {
        if ($this->logout_at) {
            return $this->logout_at;
        }
        return $this->isOnline() ? null : ($this->last_seen_at ?? $this->login_at);
    }

    public function durationLabel(): string
    {
        $end = $this->offlineAt() ?? now();
        $secs = max(0, $end->getTimestamp() - $this->login_at->getTimestamp());
        $h = intdiv($secs, 3600);
        $m = intdiv($secs % 3600, 60);

        return $h ? "{$h}h {$m}m" : ($m ? "{$m}m" : '<1m');
    }
}

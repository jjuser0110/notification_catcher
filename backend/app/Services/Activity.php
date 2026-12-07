<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/** Writes activity_logs rows. Never lets logging break the real action. */
class Activity
{
    /** Who is acting when there is no web session (e.g. a merchant on the API). */
    public static ?User $actor = null;

    /** Never stored in plain text. */
    private const SECRET = ['password', 'remember_token', 'api_token', 'api_key'];

    /** Changes to these alone are noise (heartbeats, rotation stamps). */
    private const NOISE = ['updated_at', 'last_login_at', 'last_api_used_time', 'remember_token',
        'daily_amount', 'daily_count', 'monthly_amount', 'monthly_count', 'stats_date', 'last_seen_at'];

    public static function log(string $action, ?string $description = null, ?Model $subject = null, ?array $changes = null, ?User $user = null): void
    {
        try {
            $request = request();
            ActivityLog::create([
                'user_id' => ($user ?? self::$actor ?? auth()->user())?->id,
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'description' => $description ? mb_substr($description, 0, 500) : null,
                'changes' => $changes ?: null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
                'url' => $request ? mb_substr($request->method().' '.$request->path(), 0, 500) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Called from the LogsActivity trait on model events. */
    public static function model(string $action, Model $model): void
    {
        $changes = null;
        if ($action === 'updated') {
            $changes = [];
            foreach ($model->getChanges() as $field => $new) {
                if (in_array($field, self::NOISE, true)) {
                    continue;
                }
                $old = $model->getOriginal($field);
                $changes[$field] = in_array($field, self::SECRET, true)
                    ? ['••••', '•••• (changed)']
                    : [self::scalar($old), self::scalar($new)];
            }
            if (! $changes) {
                return; // only noise changed
            }
        } elseif ($action === 'created') {
            $changes = [];
            foreach ($model->getAttributes() as $field => $value) {
                if (in_array($field, ['id', 'created_at', 'updated_at', 'request', 'response'], true)) {
                    continue;
                }
                $changes[$field] = [null, in_array($field, self::SECRET, true) ? '••••' : self::scalar($value)];
            }
        }

        self::log($action, class_basename($model).' #'.$model->getKey().self::label($model), $model, $changes);
    }

    private static function label(Model $m): string
    {
        foreach (['transaction_no', 'username', 'account_no', 'name', 'title'] as $f) {
            if (! empty($m->{$f})) {
                return ' ('.$m->{$f}.')';
            }
        }
        return '';
    }

    private static function scalar(mixed $v): mixed
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d H:i:s');
        }
        if (is_string($v) && mb_strlen($v) > 200) {
            return mb_substr($v, 0, 200).'…';
        }
        return is_scalar($v) || $v === null ? $v : json_encode($v);
    }
}

<?php

namespace App\Models\Concerns;

use App\Services\Activity;

/** Records created / updated / deleted events of the model in activity_logs. */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($m) => Activity::model('created', $m));
        static::updated(fn ($m) => Activity::model('updated', $m));
        static::deleted(fn ($m) => Activity::model('deleted', $m));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Holiday extends Model
{
    use \App\Models\Concerns\LogsActivity;

    protected $fillable = ['date', 'name', 'created_by'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function isHoliday(\DateTimeInterface|string|null $date = null): bool
    {
        $d = $date ? \Carbon\Carbon::parse($date)->toDateString() : today()->toDateString();

        return static::whereDate('date', $d)->exists();
    }
}

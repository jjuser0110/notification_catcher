<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankSetting extends Model
{
    use \App\Models\Concerns\LogsActivity;

    protected $fillable = [
        'bank_id', 'account_no', 'fullname', 'amount',
        'for_payin', 'for_payout', 'is_active', 'created_by',
        'last_api_used_time', 'daily_amount', 'daily_count',
        'monthly_amount', 'monthly_count', 'stats_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'for_payin' => 'boolean',
            'for_payout' => 'boolean',
            'is_active' => 'boolean',
            'last_api_used_time' => 'datetime',
            'daily_amount' => 'decimal:2',
            'daily_count' => 'integer',
            'monthly_amount' => 'decimal:2',
            'monthly_count' => 'integer',
            'stats_date' => 'date',
        ];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BankSettingLog::class);
    }

    /** Zero the daily / monthly counters when the day or month has moved on. */
    public function rollStats(): void
    {
        $today = now()->startOfDay();
        $last = $this->stats_date;

        if (! $last || ! $last->isSameDay($today)) {
            $this->daily_amount = 0;
            $this->daily_count = 0;
        }
        if (! $last || ! $last->isSameMonth($today, true)) {
            $this->monthly_amount = 0;
            $this->monthly_count = 0;
        }
        $this->stats_date = $today;
    }
}

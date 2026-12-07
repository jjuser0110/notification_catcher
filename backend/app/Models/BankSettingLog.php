<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankSettingLog extends Model
{
    public const TYPE_CAPITAL = 'capital';
    public const TYPE_PAYIN = 'payin';
    public const TYPE_PAYOUT = 'payout';
    public const TYPE_ADJUSTMENT = 'adjustment';

    protected $fillable = [
        'bank_setting_id', 'type', 'amount', 'balance_before', 'balance_after',
        'payin_id', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }

    public function bankSetting(): BelongsTo
    {
        return $this->belongsTo(BankSetting::class);
    }

    public function payin(): BelongsTo
    {
        return $this->belongsTo(Payin::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

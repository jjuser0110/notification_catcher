<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payout extends Model
{
    use \App\Models\Concerns\LogsActivity;

    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id', 'bank_id', 'transaction_no', 'reference_no', 'bank_code', 'bank_account',
        'bank_owner_name', 'amount', 'player', 'callback_url', 'redirect_url', 'qr_string',
        'request', 'response', 'status', 'rate', 'fee', 'approved_date', 'callback_response',
        'notify_status', 'callback_attempt', 'ip_address', 'manual_update_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'rate' => 'decimal:2',
            'fee' => 'decimal:2',
            'approved_date' => 'datetime',
            'callback_attempt' => 'integer',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function manualUpdateBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manual_update_by');
    }
}

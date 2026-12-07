<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotaLog extends Model
{
    public const TYPE_TOPUP = 'topup';
    public const TYPE_TRANSFER = 'transfer';
    public const TYPE_CONVERT_PAYIN = 'convert_payin';
    public const TYPE_CONVERT_PAYOUT = 'convert_payout';
    public const TYPE_CONVERT_ALL = 'convert_all';
    public const TYPE_PAYOUT = 'payout';
    public const TYPE_PAYOUT_REFUND = 'payout_refund';

    public const LABELS = [
        self::TYPE_TOPUP => 'Top up',
        self::TYPE_TRANSFER => 'Transfer',
        self::TYPE_CONVERT_PAYIN => 'Payin wallet → quota',
        self::TYPE_CONVERT_PAYOUT => 'Payout wallet → quota',
        self::TYPE_CONVERT_ALL => 'All wallet → quota',
        self::TYPE_PAYOUT => 'Payout',
        self::TYPE_PAYOUT_REFUND => 'Payout refund',
    ];

    protected $fillable = [
        'type', 'from_user_id', 'to_user_id', 'created_by', 'payout_id', 'amount', 'to_balance_after', 'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'to_balance_after' => 'decimal:2',
        ];
    }

    public function label(): string
    {
        return __(self::LABELS[$this->type] ?? ucfirst($this->type));
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Settlement extends Model
{
    use \App\Models\Concerns\LogsActivity;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';   // a staff member has opened it
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id', 'settlement_bank_id', 'payin_amount', 'payout_amount',
        'total_amount', 'status', 'remark', 'approved_by', 'approved_at',
        'processing_by', 'processing_at',
    ];

    protected function casts(): array
    {
        return [
            'payin_amount' => 'decimal:2',
            'payout_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'approved_at' => 'datetime',
            'processing_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function settlementBank(): BelongsTo
    {
        return $this->belongsTo(SettlementBank::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SettlementItem::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processing_by');
    }

    /** Still waiting for a decision (pending or being processed). */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING], true);
    }
}

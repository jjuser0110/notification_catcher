<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotaLog extends Model
{
    protected $fillable = [
        'from_user_id', 'to_user_id', 'created_by', 'amount', 'to_balance_after', 'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'to_balance_after' => 'decimal:2',
        ];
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
}

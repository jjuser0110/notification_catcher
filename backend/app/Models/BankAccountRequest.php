<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankAccountRequest extends Model
{
    protected $fillable = [
        'user_id', 'username', 'bank_setting_id', 'status', 'message', 'payin_id', 'ip_address', 'request',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bankSetting(): BelongsTo
    {
        return $this->belongsTo(BankSetting::class);
    }

    public function payin(): BelongsTo
    {
        return $this->belongsTo(Payin::class);
    }
}

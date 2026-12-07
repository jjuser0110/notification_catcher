<?php

namespace App\Services;

use App\Models\Payout;
use App\Models\QuotaLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every quota movement goes through here, under a row lock, and is logged. */
class QuotaService
{
    /** Admin creates new quota for a customer / merchant. */
    public static function topup(User $admin, User $to, float $amount, ?string $note = null): void
    {
        DB::transaction(function () use ($admin, $to, $amount, $note) {
            $row = User::lockForUpdate()->findOrFail($to->id);
            $row->quota = (float) $row->quota + $amount;
            $row->save();
            self::log(QuotaLog::TYPE_TOPUP, null, $row, $admin, $amount, $note);
        });
    }

    /** Customer passes part of its own quota to a user in its tree. */
    public static function transfer(User $from, User $to, float $amount, ?string $note = null): void
    {
        DB::transaction(function () use ($from, $to, $amount, $note) {
            $users = User::lockForUpdate()->whereIn('id', [$from->id, $to->id])->get()->keyBy('id');
            $src = $users[$from->id];
            $dst = $users[$to->id];
            if ($amount > (float) $src->quota) {
                throw ValidationException::withMessages([
                    'amount' => 'You can only transfer up to your available quota of '.number_format($src->quota, 2).'.',
                ]);
            }
            $src->quota = (float) $src->quota - $amount;
            $src->save();
            $dst->quota = (float) $dst->quota + $amount;
            $dst->save();
            self::log(QuotaLog::TYPE_TRANSFER, $src, $dst, $from, $amount, $note);
        });
    }

    /** Move money from the user's payin / payout wallet into its own quota. */
    public static function convert(User $user, string $wallet, float $amount): void
    {
        $column = $wallet === 'payout' ? 'payout_wallet' : 'payin_wallet';

        DB::transaction(function () use ($user, $column, $wallet, $amount) {
            $row = User::lockForUpdate()->findOrFail($user->id);
            if ($amount > (float) $row->{$column}) {
                throw ValidationException::withMessages([
                    'amount' => 'Not enough in your '.$wallet.' wallet (available '.number_format($row->{$column}, 2).').',
                ]);
            }
            $row->{$column} = (float) $row->{$column} - $amount;
            $row->all_wallet = (float) $row->all_wallet - $amount;
            $row->quota = (float) $row->quota + $amount;
            $row->save();
            self::log($wallet === 'payout' ? QuotaLog::TYPE_CONVERT_PAYOUT : QuotaLog::TYPE_CONVERT_PAYIN,
                $row, $row, $user, $amount);
        });
    }

    /**
     * Reserve quota for a payout (amount + fee). Must be called inside the
     * transaction that creates the payout. Returns false if not enough quota.
     */
    public static function chargePayout(User $merchant, Payout $payout): bool
    {
        $need = round((float) $payout->amount + (float) $payout->fee, 2);
        $row = User::lockForUpdate()->findOrFail($merchant->id);
        if ($need > (float) $row->quota) {
            return false;
        }
        $row->quota = (float) $row->quota - $need;
        $row->save();
        self::log(QuotaLog::TYPE_PAYOUT, $row, $row, null, -$need, 'Payout '.$payout->transaction_no, $payout->id);

        return true;
    }

    /** Give the quota back when a payout is rejected. Idempotent. */
    public static function refundPayout(Payout $payout, User $by): void
    {
        DB::transaction(function () use ($payout, $by) {
            $charged = QuotaLog::where('payout_id', $payout->id)->where('type', QuotaLog::TYPE_PAYOUT)->first();
            if (! $charged || QuotaLog::where('payout_id', $payout->id)->where('type', QuotaLog::TYPE_PAYOUT_REFUND)->exists()) {
                return;
            }
            $amount = abs((float) $charged->amount);
            $row = User::lockForUpdate()->findOrFail($payout->user_id);
            $row->quota = (float) $row->quota + $amount;
            $row->save();
            self::log(QuotaLog::TYPE_PAYOUT_REFUND, null, $row, $by, $amount, 'Rejected '.$payout->transaction_no, $payout->id);
        });
    }

    private static function log(string $type, ?User $from, User $to, ?User $by, float $amount, ?string $note = null, ?int $payoutId = null): void
    {
        QuotaLog::create([
            'type' => $type,
            'from_user_id' => $from?->id,
            'to_user_id' => $to->id,
            'created_by' => $by?->id ?? $to->id,
            'payout_id' => $payoutId,
            'amount' => $amount,
            'to_balance_after' => $to->quota,
            'note' => $note,
        ]);
    }
}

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

    /**
     * Move money from a wallet of $source into the quota of $by.
     * $source is $by itself, or (for an agent) one of its merchants.
     * $wallet: payin | payout | all  ("all" draws payin first, then payout).
     * all_wallet always drops by the same amount, so it stays payin + payout.
     */
    public static function convert(User $by, User $source, string $wallet, float $amount): void
    {
        DB::transaction(function () use ($by, $source, $wallet, $amount) {
            // Lock both rows in id order so two conversions can't deadlock.
            $rows = User::whereIn('id', array_unique([$by->id, $source->id]))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $src = $rows[$source->id];
            $dst = $rows[$by->id];   // same instance as $src when converting your own wallet

            $payin = (float) $src->payin_wallet;
            $payout = (float) $src->payout_wallet;
            $available = match ($wallet) {
                'payin' => $payin,
                'payout' => $payout,
                default => min($payin + $payout, (float) $src->all_wallet),
            };
            if ($amount > round($available, 2)) {
                $whose = $src->id === $dst->id ? 'your' : $src->username.'\'s';
                $label = $wallet === 'all' ? 'wallets' : $wallet.' wallet';
                throw ValidationException::withMessages([
                    'amount' => "Not enough in $whose $label (available ".number_format($available, 2).').',
                ]);
            }

            $fromPayin = match ($wallet) { 'payin' => $amount, 'payout' => 0.0, default => min($amount, $payin) };
            $fromPayout = round($amount - $fromPayin, 2);

            $src->payin_wallet = round($payin - $fromPayin, 2);
            $src->payout_wallet = round($payout - $fromPayout, 2);
            $src->all_wallet = round((float) $src->all_wallet - $amount, 2);
            $dst->quota = round((float) $dst->quota + $amount, 2);
            $src->save();
            if ($dst !== $src) {
                $dst->save();
            }

            $type = match ($wallet) {
                'payin' => QuotaLog::TYPE_CONVERT_PAYIN,
                'payout' => QuotaLog::TYPE_CONVERT_PAYOUT,
                default => QuotaLog::TYPE_CONVERT_ALL,
            };
            $parts = array_filter([
                $fromPayin > 0 ? 'payin '.number_format($fromPayin, 2) : null,
                $fromPayout > 0 ? 'payout '.number_format($fromPayout, 2) : null,
            ]);
            $note = ($src->id === $dst->id ? '' : 'From '.$src->username.': ').implode(' + ', $parts);

            self::log($type, $src, $dst, $by, $amount, $note);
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

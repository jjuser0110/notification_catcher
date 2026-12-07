<?php

namespace App\Services;

use App\Models\BankSetting;
use App\Models\BankSettingLog;
use App\Models\Payin;
use Illuminate\Support\Facades\DB;

/** Every change to a bank account's balance goes through here and is logged. */
class BankLedger
{
    /** Opening balance keyed in when the account is created. */
    public static function capital(BankSetting $account, float $amount, ?int $userId): void
    {
        BankSettingLog::create([
            'bank_setting_id' => $account->id,
            'type' => BankSettingLog::TYPE_CAPITAL,
            'amount' => $amount,
            'balance_before' => 0,
            'balance_after' => $amount,
            'note' => 'Opening capital',
            'created_by' => $userId,
        ]);
    }

    /** Manual balance correction from the edit form. */
    public static function adjust(BankSetting $account, float $newBalance, ?int $userId): void
    {
        DB::transaction(function () use ($account, $newBalance, $userId) {
            $row = BankSetting::lockForUpdate()->findOrFail($account->id);
            $before = (float) $row->amount;
            if (round($newBalance - $before, 2) == 0.0) {
                return;
            }
            $row->amount = $newBalance;
            $row->save();

            BankSettingLog::create([
                'bank_setting_id' => $row->id,
                'type' => BankSettingLog::TYPE_ADJUSTMENT,
                'amount' => round($newBalance - $before, 2),
                'balance_before' => $before,
                'balance_after' => $newBalance,
                'note' => 'Manual adjustment',
                'created_by' => $userId,
            ]);
        });
    }

    /** Money in from a successful payin: bump balance + daily/monthly counters. Idempotent. */
    public static function creditPayin(Payin $payin, ?int $userId = null): void
    {
        if (! $payin->bank_setting_id) {
            return;
        }

        DB::transaction(function () use ($payin, $userId) {
            $row = BankSetting::lockForUpdate()->find($payin->bank_setting_id);
            if (! $row || BankSettingLog::where('payin_id', $payin->id)->exists()) {
                return;
            }

            $amount = (float) $payin->amount;
            $before = (float) $row->amount;

            $row->rollStats();
            $row->amount = $before + $amount;
            $row->daily_amount = (float) $row->daily_amount + $amount;
            $row->daily_count = $row->daily_count + 1;
            $row->monthly_amount = (float) $row->monthly_amount + $amount;
            $row->monthly_count = $row->monthly_count + 1;
            $row->save();

            BankSettingLog::create([
                'bank_setting_id' => $row->id,
                'type' => BankSettingLog::TYPE_PAYIN,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $before + $amount,
                'payin_id' => $payin->id,
                'note' => 'Payin '.$payin->transaction_no,
                'created_by' => $userId,
            ]);
        });
    }
}

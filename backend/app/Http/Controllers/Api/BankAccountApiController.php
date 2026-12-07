<?php

namespace App\Http\Controllers\Api;

use App\Models\BankSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * POST /api/pg/bank-account
 * Hands out one of our payin bank accounts, rotating by last_api_used_time:
 * the account used longest ago (or never) goes first and is stamped "now".
 *
 * Body: username, signature = sha256(username + api_key)
 */
class BankAccountApiController extends GatewayApiController
{
    public function request(Request $request): JsonResponse
    {
        $request->validate([
            'username' => ['required', 'string'],
            'signature' => ['required', 'string'],
        ]);

        $merchant = $this->authenticate($request, [$request->input('username'), '{api_key}']);
        if ($merchant instanceof JsonResponse) {
            return $merchant;
        }
        if ($error = $this->serviceCheck($merchant, 'payin')) {
            return $error;
        }

        $account = DB::transaction(function () {
            $account = BankSetting::with('bank')
                ->where('is_active', true)
                ->where('for_payin', true)
                ->whereHas('bank', fn ($b) => $b->where('is_active', true))
                ->orderByRaw('last_api_used_time IS NOT NULL')   // never-used first
                ->orderBy('last_api_used_time')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            $account?->forceFill(['last_api_used_time' => now()])->save();

            return $account;
        });

        if (! $account) {
            return $this->fail('No bank account is available right now.', 503);
        }

        return $this->ok('Bank account assigned.', [
            'bank_setting_id' => $account->id,
            'bank_name' => $account->bank->name,
            'bank_code' => $account->bank->code,
            'account_no' => $account->account_no,
            'account_name' => $account->fullname,
        ]);
    }
}

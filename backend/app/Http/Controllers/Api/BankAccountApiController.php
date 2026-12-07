<?php

namespace App\Http\Controllers\Api;

use App\Models\BankAccountRequest;
use App\Models\BankSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * POST /api/get_bank_account
 * Hands out one of our payin bank accounts, rotating by last_api_used_time:
 * the account used longest ago (or never) goes first and is stamped "now".
 * Every call is logged in bank_account_requests (which merchant got which account).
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
            return $this->logged($request, null, null, $merchant);
        }
        if ($error = $this->serviceCheck($merchant, 'payin')) {
            return $this->logged($request, $merchant, null, $error);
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
            return $this->logged($request, $merchant, null, $this->fail('No bank account is available right now.', 503));
        }

        return $this->logged($request, $merchant, $account, $this->ok('Bank account assigned.', [
            'bank_setting_id' => $account->id,
            'bank_name' => $account->bank->name,
            'bank_code' => $account->bank->code,
            'account_no' => $account->account_no,
            'account_name' => $account->fullname,
        ]));
    }

    /** Record the call, then pass the response through. */
    private function logged(Request $request, ?User $merchant, ?BankSetting $account, JsonResponse $response): JsonResponse
    {
        $body = $response->getData(true);

        BankAccountRequest::create([
            'user_id' => $merchant?->id,
            'username' => mb_substr((string) $request->input('username'), 0, 255),
            'bank_setting_id' => $account?->id,
            'status' => ($body['status'] ?? false) ? 'success' : 'failed',
            'message' => ($body['status'] ?? false) ? null : mb_substr((string) ($body['message'] ?? ''), 0, 255),
            'ip_address' => $request->ip(),
            'request' => json_encode($request->except('signature')),
        ]);

        return $response;
    }
}

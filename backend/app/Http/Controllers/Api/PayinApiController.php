<?php

namespace App\Http\Controllers\Api;

use App\Models\BankAccountRequest;
use App\Models\BankSetting;
use App\Models\Payin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * POST /api/pg/payin
 * Body: reference_no, bank_setting_id, username, amount, callback_url,
 *       redirect_url, player, signature
 * signature = sha256(username + api_key + reference_no + amount)
 * (amount exactly as sent, e.g. "100.00")
 */
class PayinApiController extends GatewayApiController
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'reference_no' => ['required', 'string', 'max:100'],
            'bank_setting_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'callback_url' => ['required', 'url', 'max:1000'],
            'redirect_url' => ['nullable', 'url', 'max:1000'],
            'player' => ['nullable', 'string', 'max:255'],
            'signature' => ['required', 'string'],
        ]);

        $merchant = $this->authenticate($request, [
            $data['username'], '{api_key}', $data['reference_no'], $request->input('amount'),
        ]);
        if ($merchant instanceof JsonResponse) {
            return $merchant;
        }
        if ($error = $this->serviceCheck($merchant, 'payin')) {
            return $error;
        }

        $account = BankSetting::with('bank')->where('id', $data['bank_setting_id'])
            ->where('is_active', true)->where('for_payin', true)->first();
        if (! $account) {
            return $this->fail('Bank account is not available. Request a new one.', 422);
        }

        if (Payin::where('user_id', $merchant->id)->where('reference_no', $data['reference_no'])->exists()) {
            return $this->fail('Duplicate reference_no.', 409);
        }

        $payin = DB::transaction(function () use ($merchant, $account, $data, $request) {
            $payin = Payin::create([
                'user_id' => $merchant->id,
                'bank_setting_id' => $account->id,
                'transaction_no' => 'TMP'.Str::uuid(),
                'amount' => round((float) $data['amount'], 2),
                'reference_no' => $data['reference_no'],
                'player' => $data['player'] ?? null,
                'callback_url' => $data['callback_url'],
                'redirect_url' => $data['redirect_url'] ?? null,
                'request' => json_encode($request->except('signature')),
                'status' => Payin::STATUS_PENDING,
                'rate' => $merchant->effectivePayinRate(),
                'ip_address' => $request->ip(),
            ]);
            $payin->transaction_no = $this->runningNo('PI', $payin->id);
            $payin->save();

            // Link the latest unused bank request for this merchant + account.
            BankAccountRequest::where('user_id', $merchant->id)
                ->where('bank_setting_id', $account->id)
                ->where('status', 'success')
                ->whereNull('payin_id')
                ->latest('id')
                ->limit(1)
                ->update(['payin_id' => $payin->id]);

            return $payin;
        });

        $body = [
            'transaction_no' => $payin->transaction_no,
            'reference_no' => $payin->reference_no,
            'amount' => number_format((float) $payin->amount, 2, '.', ''),
            'status' => $payin->status,
            'bank_setting_id' => $account->id,
            'bank_name' => $account->bank?->name,
            'bank_code' => $account->bank?->code,
            'account_no' => $account->account_no,
            'account_name' => $account->fullname,
            'created_at' => $payin->created_at->toDateTimeString(),
        ];
        $payin->forceFill(['response' => json_encode($body)])->save();

        return $this->ok('Payin created.', $body, 201);
    }
}

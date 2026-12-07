<?php

namespace App\Http\Controllers\Api;

use App\Models\Bank;
use App\Models\Payout;
use App\Services\FpsQr;
use App\Services\QuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * POST /api/payout   (requires quota >= amount + fee; quota is deducted on submit)
 * Body: reference_no, bank_code, bank_account, bank_owner_name, username,
 *       amount, callback_url, redirect_url, player, signature
 * signature = sha256(username + api_key + reference_no + amount)
 * bank_account must be an FPS mobile: +852-XXXXXXXX
 */
class PayoutApiController extends GatewayApiController
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'reference_no' => ['required', 'string', 'max:100'],
            'bank_code' => ['required', 'string', 'max:20'],
            'bank_account' => ['required', 'string', 'regex:'.FpsQr::ACCOUNT_PATTERN],
            'bank_owner_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'callback_url' => ['required', 'url', 'max:1000'],
            'redirect_url' => ['nullable', 'url', 'max:1000'],
            'player' => ['nullable', 'string', 'max:255'],
            'signature' => ['required', 'string'],
        ], [
            'bank_account.regex' => 'bank_account must be in the format +852-XXXXXXXX.',
        ]);

        $merchant = $this->authenticate($request, [
            $data['username'], '{api_key}', $data['reference_no'], $request->input('amount'),
        ]);
        if ($merchant instanceof JsonResponse) {
            return $merchant;
        }
        if ($error = $this->serviceCheck($merchant, 'payout')) {
            return $error;
        }

        $bank = Bank::where('code', $data['bank_code'])->where('is_active', true)->first();
        if (! $bank) {
            return $this->fail('Unknown bank_code.', 422);
        }

        if (Payout::where('user_id', $merchant->id)->where('reference_no', $data['reference_no'])->exists()) {
            return $this->fail('Duplicate reference_no.', 409);
        }

        $amount = round((float) $data['amount'], 2);
        $rate = (float) ($merchant->payout_rate ?? 0);

        $fee = round($amount * $rate / 100, 2);
        if ((float) $merchant->quota < $amount + $fee) {
            return $this->fail('Insufficient quota. Required '.number_format($amount + $fee, 2)
                .' (amount + fee), available '.number_format((float) $merchant->quota, 2).'.', 422);
        }

        try {
            $payout = $this->createPayout($merchant, $bank, $data, $amount, $rate, $request);
        } catch (\RuntimeException $e) {
            if ($e->getMessage() !== 'insufficient_quota') {
                throw $e;
            }
            return $this->fail('Insufficient quota.', 422);
        }

        return $this->respond($payout);
    }

    private function createPayout($merchant, Bank $bank, array $data, float $amount, float $rate, Request $request): Payout
    {
        return DB::transaction(function () use ($merchant, $bank, $data, $amount, $rate, $request) {
            $payout = Payout::create([
                'user_id' => $merchant->id,
                'bank_id' => $bank->id,
                'transaction_no' => 'TMP'.Str::uuid(),
                'reference_no' => $data['reference_no'],
                'bank_code' => $bank->code,
                'bank_account' => $data['bank_account'],
                'bank_owner_name' => $data['bank_owner_name'],
                'amount' => $amount,
                'player' => $data['player'] ?? null,
                'callback_url' => $data['callback_url'],
                'redirect_url' => $data['redirect_url'] ?? null,
                'qr_string' => FpsQr::build($bank->code, $data['bank_account'], $amount),
                'request' => json_encode($request->except('signature')),
                'status' => Payout::STATUS_PENDING,
                'rate' => $rate,
                'fee' => round($amount * $rate / 100, 2),
                'ip_address' => $request->ip(),
            ]);
            $payout->transaction_no = $this->runningNo('PO', $payout->id);
            $payout->save();

            // Payout spends the merchant's quota (amount + fee); roll back if not enough.
            if (! QuotaService::chargePayout($merchant, $payout)) {
                throw new \RuntimeException('insufficient_quota');
            }

            return $payout;
        });
    }

    private function respond(Payout $payout): JsonResponse
    {
        $body = [
            'transaction_no' => $payout->transaction_no,
            'reference_no' => $payout->reference_no,
            'amount' => number_format((float) $payout->amount, 2, '.', ''),
            'status' => $payout->status,
            'bank_code' => $payout->bank_code,
            'bank_account' => $payout->bank_account,
            'bank_owner_name' => $payout->bank_owner_name,
            'created_at' => $payout->created_at->toDateTimeString(),
        ];
        $payout->forceFill(['response' => json_encode($body)])->save();

        return $this->ok('Payout created.', $body, 201);
    }
}

<?php

namespace App\Services;

use App\Models\Payin;
use App\Models\Payout;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Notifies the merchant's callback_url when a payin or payout is decided.
 *
 * POST JSON body:
 *   type, transaction_no, reference_no, amount, status, approved_date,
 *   (payin) nett_amount, (payout) fee, signature
 * signature = sha256(username + api_key + reference_no + amount + status)
 *   amount is always sent with two decimals, e.g. "100.00".
 *
 * The merchant should reply HTTP 2xx. The result is kept on the row:
 * notify_status (success / failed), callback_attempt (+1), callback_response.
 */
class CallbackService
{
    public static function send(Payin|Payout $txn): bool
    {
        $txn->loadMissing('merchant');
        $merchant = $txn->merchant;
        $type = $txn instanceof Payin ? 'payin' : 'payout';

        if (! $txn->callback_url || ! $merchant) {
            return false;
        }

        $amount = number_format((float) $txn->amount, 2, '.', '');
        $payload = [
            'type' => $type,
            'transaction_no' => $txn->transaction_no,
            'reference_no' => $txn->reference_no,
            'amount' => $amount,
            'status' => $txn->status,
            'approved_date' => $txn->approved_date?->format('Y-m-d H:i:s'),
        ];
        if ($txn instanceof Payin) {
            $payload['nett_amount'] = $txn->nett_amount !== null ? number_format((float) $txn->nett_amount, 2, '.', '') : null;
        } else {
            $payload['fee'] = $txn->fee !== null ? number_format((float) $txn->fee, 2, '.', '') : null;
        }
        $payload['signature'] = hash('sha256', $merchant->username.$merchant->api_key.$txn->reference_no.$amount.$txn->status);

        try {
            $res = Http::timeout(10)->connectTimeout(5)->acceptJson()->asJson()->post($txn->callback_url, $payload);
            $ok = $res->successful();
            $response = 'HTTP '.$res->status().': '.mb_substr($res->body(), 0, 2000);
        } catch (Throwable $e) {
            $ok = false;
            $response = 'Error: '.mb_substr($e->getMessage(), 0, 2000);
        }

        $txn->forceFill([
            'notify_status' => $ok ? 'success' : 'failed',
            'callback_attempt' => (int) $txn->callback_attempt + 1,
            'callback_response' => $response,
        ])->saveQuietly();

        Activity::log('callback', ucfirst($type).' '.$txn->transaction_no.' callback '.($ok ? 'delivered' : 'failed').' ('.$response.')', $txn);

        return $ok;
    }
}

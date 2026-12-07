<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Shared bits for the merchant-facing gateway API.
 *
 * Every request sends header `Authorization: Bearer <api_token>` and carries
 * `username` (the merchant) and `signature` in the body:
 *     signature = sha256( concatenation of the endpoint's fields, in order )
 * where the merchant's api_key is one of those fields and is never sent.
 */
abstract class GatewayApiController extends Controller
{
    /** Resolve the merchant and check the signature; returns an error response on failure. */
    protected function authenticate(Request $request, array $parts): User|JsonResponse
    {
        $merchant = User::where('role', User::ROLE_MERCHANT)
            ->where('username', (string) $request->input('username'))
            ->first();

        if (! $merchant || ! $merchant->api_key || ! $merchant->api_token) {
            return $this->fail('Invalid username or signature.', 401);
        }

        // Header: Authorization: Bearer <api_token>
        if (! hash_equals($merchant->api_token, (string) $request->bearerToken())) {
            return $this->fail('Invalid or missing bearer token.', 401);
        }

        $expected = hash('sha256', implode('', array_map(
            fn ($p) => $p === '{api_key}' ? $merchant->api_key : (string) $p,
            $parts,
        )));

        if (! hash_equals($expected, strtolower((string) $request->input('signature')))) {
            return $this->fail('Invalid username or signature.', 401);
        }

        if (! $merchant->is_active) {
            return $this->fail('Merchant account is disabled.', 403);
        }

        // Anything the API creates is attributed to this merchant in the activity log.
        \App\Services\Activity::$actor = $merchant;

        return $merchant;
    }

    /** Platform switch (maintenance) + the merchant's own / upline switch. */
    protected function serviceCheck(User $merchant, string $service): ?JsonResponse
    {
        $settings = MasterSetting::current();
        $on = $service === 'payout' ? $settings->payout_enabled : $settings->payin_enabled;

        if (! $on) {
            return $this->fail(ucfirst($service).' is under maintenance. Please try again later.', 503);
        }
        if (! $merchant->serviceEnabled($service)) {
            return $this->fail(ucfirst($service).' is not enabled for this account.', 403);
        }
        return null;
    }

    protected function ok(string $message, array $data, int $code = 200): JsonResponse
    {
        return response()->json(['status' => true, 'message' => $message, 'data' => $data], $code);
    }

    protected function fail(string $message, int $code): JsonResponse
    {
        return response()->json(['status' => false, 'message' => $message], $code);
    }

    /** Running number, e.g. PI0000000001 — derived from the row id so it never collides. */
    protected function runningNo(string $prefix, int $id): string
    {
        return $prefix.str_pad((string) $id, 10, '0', STR_PAD_LEFT);
    }
}

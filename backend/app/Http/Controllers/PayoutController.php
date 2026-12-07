<?php

namespace App\Http\Controllers;

use App\Models\Payout;
use App\Services\QrCode;
use App\Services\QuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Payout::with('merchant', 'bank', 'manualUpdateBy')->latest('id');

        if ($user->isCustomer()) {
            $query->whereIn('user_id', $user->descendantMerchantIds() ?: [0]);
        } elseif ($user->isMerchant()) {
            $query->where('user_id', $user->id);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->query('q')) {
            $query->where(fn ($w) => $w->where('transaction_no', 'like', "%{$search}%")
                ->orWhere('reference_no', 'like', "%{$search}%")
                ->orWhere('bank_account', 'like', "%{$search}%")
                ->orWhere('player', 'like', "%{$search}%"));
        }

        return view('payouts.index', [
            'payouts' => $query->paginate(20)->withQueryString(),
            'status' => $status,
            'canProcess' => $user->isStaffSide(),
        ]);
    }

    /** Details popup (JSON). Staff also get the FPS QR and approve / reject links. */
    public function details(Request $request, Payout $payout): JsonResponse
    {
        $user = $request->user();
        $this->authorizeView($user, $payout);
        $staff = $user->isStaffSide();
        $payout->load('merchant', 'bank', 'manualUpdateBy');

        return response()->json([
            'id' => $payout->id,
            'transaction_no' => $payout->transaction_no,
            'reference_no' => $payout->reference_no,
            'merchant' => $payout->merchant?->username,
            'player' => $payout->player,
            'bank' => trim(($payout->bank?->name ?? '').' ('.$payout->bank_code.')'),
            'bank_account' => $payout->bank_account,
            'bank_owner_name' => $payout->bank_owner_name,
            'amount' => number_format((float) $payout->amount, 2),
            'fee' => $payout->fee !== null ? number_format((float) $payout->fee, 2) : null,
            'rate' => $payout->rate,
            'status' => $payout->status,
            'status_label' => __(ucfirst($payout->status)),
            'can_process' => $staff,
            'created_at' => $payout->created_at->format('Y-m-d H:i:s'),
            'approved_date' => $payout->approved_date?->format('Y-m-d H:i:s'),
            'processed_by' => $payout->manualUpdateBy?->username,
            'qr_string' => $staff ? $payout->qr_string : null,
            'qr_svg' => $staff && $payout->qr_string ? QrCode::svg($payout->qr_string, 5) : null,
            'approve_url' => $staff ? route('payouts.approve', $payout) : null,
            'reject_url' => $staff ? route('payouts.reject', $payout) : null,
        ])->header('Cache-Control', 'no-store');
    }

    /** Staff-side: mark a pending payout as paid. */
    public function approve(Request $request, Payout $payout): RedirectResponse
    {
        return $this->decide($request, $payout, Payout::STATUS_SUCCESS, 'approved');
    }

    /** Staff-side: mark a pending payout as failed (not paid). */
    public function reject(Request $request, Payout $payout): RedirectResponse
    {
        return $this->decide($request, $payout, Payout::STATUS_FAILED, 'rejected');
    }

    private function decide(Request $request, Payout $payout, string $status, string $verb): RedirectResponse
    {
        // Only flips a payout that is still pending, so a double click can't process it twice.
        $updated = Payout::whereKey($payout->id)
            ->where('status', Payout::STATUS_PENDING)
            ->update([
                'status' => $status,
                'approved_date' => now(),
                'manual_update_by' => $request->user()->id,
                'updated_at' => now(),
            ]);

        if (! $updated) {
            return back()->with('ok', 'Payout '.$payout->transaction_no.' was already processed.');
        }

        \App\Services\Activity::log($verb, 'Payout '.$payout->transaction_no.' '.$verb, $payout,
            ['status' => [Payout::STATUS_PENDING, $status]]);

        // Not paid: give the reserved quota back to the merchant.
        if ($status === Payout::STATUS_FAILED) {
            QuotaService::refundPayout($payout, $request->user());
        }

        $payout->refresh();
        $note = ! $payout->callback_url ? ''
            : (\App\Services\CallbackService::send($payout) ? ' Callback delivered.' : ' Callback failed ('.mb_substr((string) $payout->callback_response, 0, 120).').');

        return back()->with('ok', 'Payout '.$payout->transaction_no.' '.$verb.'.'.$note);
    }

    /** Staff see every payout; an agent sees its merchants'; a merchant sees its own. */
    private function authorizeView(\App\Models\User $user, Payout $payout): void
    {
        if ($user->isStaffSide()) {
            return;
        }
        if ($user->isMerchant()) {
            abort_unless($payout->user_id === $user->id, 403);
            return;
        }
        abort_unless(in_array($payout->user_id, $user->descendantMerchantIds(), true), 403);
    }
}

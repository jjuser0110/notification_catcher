<?php

namespace App\Http\Controllers;

use App\Models\Payin;
use App\Models\User;
use App\Services\Activity;
use App\Services\BankLedger;
use App\Services\CallbackService;
use App\Services\PayinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PayinController extends Controller
{
    public function index(Request $request): View
    {
        $query = Payin::with('merchant', 'bankSetting.bank', 'manualUpdateBy')->latest('id');
        $this->scope($query, $request->user());

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->query('q')) {
            $query->where(fn ($w) => $w->where('transaction_no', 'like', "%{$search}%")
                ->orWhere('reference_no', 'like', "%{$search}%")
                ->orWhere('player', 'like', "%{$search}%"));
        }

        return view('payins.index', [
            'payins' => $query->paginate(20)->withQueryString(),
            'status' => $status,
            'canProcess' => $request->user()->isStaffSide(),
        ]);
    }

    /** Old detail page: details are a popup on the list now. */
    public function show(Request $request, Payin $payin): RedirectResponse
    {
        $this->authorizeView($request->user(), $payin);

        return redirect()->route('payins.index', ['q' => $payin->transaction_no]);
    }

    /** Full details for the popup (JSON). Approve / reject / callback links only for staff. */
    public function details(Request $request, Payin $payin): JsonResponse
    {
        $user = $request->user();
        $this->authorizeView($user, $payin);
        $payin->load('merchant', 'bankSetting.bank', 'logs.user', 'manualUpdateBy');
        $bs = $payin->bankSetting;
        $staff = $user->isStaffSide();
        $money = fn ($v) => $v !== null ? number_format((float) $v, 2) : null;

        return response()->json([
            'transaction_no' => $payin->transaction_no,
            'reference_no' => $payin->reference_no,
            'merchant' => $payin->merchant?->username,
            'player' => $payin->player,
            'amount' => $money($payin->amount),
            'rate' => $payin->rate !== null ? number_format((float) $payin->rate, 2).'%' : null,
            'nett_amount' => $money($payin->nett_amount),
            'status' => $payin->status,
            'status_label' => __(ucfirst($payin->status)),
            'bank' => $bs ? trim(($bs->bank?->name ?? '').' · '.$bs->account_no) : null,
            'bank_owner' => $bs?->fullname,
            'created_at' => $payin->created_at->format('Y-m-d H:i:s'),
            'approved_date' => $payin->approved_date?->format('Y-m-d H:i:s'),
            'processed_by' => $payin->manualUpdateBy?->username,
            'ip_address' => $staff ? $payin->ip_address : null,
            'callback_url' => $payin->callback_url,
            'redirect_url' => $payin->redirect_url,
            'notify_status' => $payin->notify_status,
            'callback_attempt' => (int) $payin->callback_attempt,
            'callback_response' => $payin->callback_response,
            'splits' => $payin->logs->map(fn ($l) => [
                'user' => $l->user?->username, 'role' => __(ucfirst((string) $l->user?->role)),
                'rate' => number_format((float) $l->rate, 2).'%', 'amount' => $money($l->amount),
            ])->values(),
            'can_process' => $staff,
            'approve_url' => $staff ? route('payins.approve', $payin) : null,
            'reject_url' => $staff ? route('payins.reject', $payin) : null,
            // Anyone who can see this payin may resend its callback once it is decided.
            'can_callback' => $payin->status !== Payin::STATUS_PENDING && (bool) $payin->callback_url,
            'callback_url_send' => route('payins.callback', $payin),
        ])->header('Cache-Control', 'no-store');
    }

    /** Staff-side manual approval: mark success, split to wallets, credit our bank, notify the merchant. */
    public function approve(Request $request, Payin $payin): RedirectResponse
    {
        abort_unless($request->user()->isStaffSide(), 403);

        $done = DB::transaction(function () use ($request, $payin) {
            $locked = Payin::whereKey($payin->id)->lockForUpdate()->first();
            if ($locked->status !== Payin::STATUS_PENDING) {
                return false;
            }
            $rate = $locked->merchant->effectivePayinRate();
            $locked->forceFill([
                'status' => Payin::STATUS_SUCCESS,
                'approved_date' => now(),
                'rate' => $rate,
                'nett_amount' => round((float) $locked->amount * $rate / 100, 2),
                'manual_update_by' => $request->user()->id,
            ])->save();

            PayinService::distribute($locked);
            // Money landed in our bank account: update its balance, counters and log.
            BankLedger::creditPayin($locked, $request->user()->id);

            return $locked;
        });

        if (! $done) {
            return back()->with('ok', 'Payin '.$payin->transaction_no.' was already processed.');
        }

        Activity::log('approved', 'Payin '.$payin->transaction_no.' approved', $done, ['status' => [Payin::STATUS_PENDING, Payin::STATUS_SUCCESS]]);

        return back()->with('ok', 'Payin '.$payin->transaction_no.' approved and split to wallets. '.$this->notify($done));
    }

    /** Staff-side: money never arrived — mark failed and notify the merchant. */
    public function reject(Request $request, Payin $payin): RedirectResponse
    {
        abort_unless($request->user()->isStaffSide(), 403);

        $updated = Payin::whereKey($payin->id)->where('status', Payin::STATUS_PENDING)->update([
            'status' => Payin::STATUS_FAILED,
            'approved_date' => now(),
            'manual_update_by' => $request->user()->id,
            'updated_at' => now(),
        ]);

        if (! $updated) {
            return back()->with('ok', 'Payin '.$payin->transaction_no.' was already processed.');
        }

        $payin->refresh();
        Activity::log('rejected', 'Payin '.$payin->transaction_no.' rejected', $payin, ['status' => [Payin::STATUS_PENDING, Payin::STATUS_FAILED]]);

        return back()->with('ok', 'Payin '.$payin->transaction_no.' rejected. '.$this->notify($payin));
    }

    /** Staff-side: (re)send the callback for a decided payin. */
    public function callback(Request $request, Payin $payin): RedirectResponse
    {
        // Staff, the merchant itself, or its agent may resend; approve / reject stay staff-only.
        $this->authorizeView($request->user(), $payin);

        if ($payin->status === Payin::STATUS_PENDING) {
            return back()->with('ok', 'Payin '.$payin->transaction_no.' is still pending — approve or reject it first.');
        }

        return back()->with('ok', 'Payin '.$payin->transaction_no.': '.$this->notify($payin));
    }

    private function notify(Payin $payin): string
    {
        if (! $payin->callback_url) {
            return 'No callback URL on this payin.';
        }

        return CallbackService::send($payin)
            ? 'Callback delivered.'
            : 'Callback failed ('.mb_substr((string) $payin->callback_response, 0, 120).').';
    }

    private function scope($query, User $user): void
    {
        if ($user->isStaffSide()) {
            return;
        }
        if ($user->isCustomer()) {
            $query->whereIn('user_id', $user->descendantMerchantIds() ?: [0]);
            return;
        }
        // merchant
        $query->where('user_id', $user->id);
    }

    private function authorizeView(User $user, Payin $payin): void
    {
        if ($user->isStaffSide()) return;
        if ($user->isMerchant()) {
            abort_unless($payin->user_id === $user->id, 403);
            return;
        }
        abort_unless(in_array($payin->user_id, $user->descendantMerchantIds(), true), 403);
    }
}

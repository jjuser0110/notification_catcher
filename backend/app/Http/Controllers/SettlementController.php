<?php

namespace App\Http\Controllers;

use App\Models\Settlement;
use App\Models\SettlementBank;
use App\Models\User;
use App\Services\Activity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettlementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Settlement::with('user', 'settlementBank.bank', 'items.merchant', 'processor')->latest('id');
        $this->scope($query, $user);

        if ($status = $request->query('status')) {
            // "Pending" means still waiting: includes ones a staff member is processing.
            $status === Settlement::STATUS_PENDING
                ? $query->whereIn('status', [Settlement::STATUS_PENDING, Settlement::STATUS_PROCESSING])
                : $query->where('status', $status);
        }

        // Filter by user: the agent who submitted it, or a merchant included in it.
        $filterUsers = $this->filterUsersFor($user);
        $userId = (int) $request->query('user_id');
        if ($userId && $filterUsers->contains('id', $userId)) {
            $query->where(fn ($w) => $w->where('user_id', $userId)
                ->orWhereHas('items', fn ($i) => $i->where('merchant_id', $userId)));
        } else {
            $userId = null;
        }

        return view('settlements.index', [
            'settlements' => $query->paginate(20)->withQueryString(),
            'status' => $status,
            'userId' => $userId,
            'filterUsers' => $filterUsers->groupBy('role'),
            'canApprove' => $user->isStaffSide(),
        ]);
    }

    /** Staff see every settlement; an agent sees their own; a merchant sees the ones that include them. */
    private function scope($query, User $user): void
    {
        if ($user->isStaffSide()) {
            return;
        }
        if ($user->isMerchant()) {
            $query->whereHas('items', fn ($i) => $i->where('merchant_id', $user->id));
            return;
        }
        $query->where('user_id', $user->id);
    }

    /** Users offered in the filter: staff get every agent and merchant, an agent gets their merchants. */
    private function filterUsersFor(User $user)
    {
        $cols = ['id', 'username', 'name', 'role'];
        if ($user->isStaffSide()) {
            return User::whereIn('role', [User::ROLE_CUSTOMER, User::ROLE_MERCHANT])->orderBy('username')->get($cols);
        }
        if ($user->isCustomer()) {
            return User::whereIn('id', $user->descendantMerchantIds() ?: [0])->orderBy('username')->get($cols);
        }

        return collect();
    }
    /** Agent (customer) builds a settlement from their merchants' wallets. */
    public function create(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isCustomer(), 403, 'Only agents can create settlements.');

        $merchants = User::whereIn('id', $user->descendantMerchantIds() ?: [0])
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'payin_wallet', 'payout_wallet']);

        return view('settlements.create', [
            'merchants' => $merchants,
            'settlementBanks' => SettlementBank::where('user_id', $user->id)
                ->where('is_active', true)->with('bank')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isCustomer(), 403);

        $request->validate([
            'settlement_bank_id' => ['required', 'exists:settlement_banks,id'],
            'payin' => ['array'],
            'payout' => ['array'],
        ]);

        $bank = SettlementBank::where('user_id', $user->id)->findOrFail($request->input('settlement_bank_id'));
        $allowed = $user->descendantMerchantIds();

        $payin = $request->input('payin', []);
        $payout = $request->input('payout', []);
        $merchantIds = array_unique(array_merge(array_keys($payin), array_keys($payout)));

        $rows = [];
        $totalPayin = 0.0;
        $totalPayout = 0.0;

        foreach ($merchantIds as $mid) {
            if (! in_array((int) $mid, $allowed, true)) continue;
            $pin = round((float) ($payin[$mid] ?? 0), 2);
            $pout = round((float) ($payout[$mid] ?? 0), 2);
            if ($pin <= 0 && $pout <= 0) continue;

            $merchant = User::find($mid);
            if ($pin > (float) $merchant->payin_wallet) {
                throw ValidationException::withMessages([
                    "payin.$mid" => "Payin amount exceeds {$merchant->username}'s wallet.",
                ]);
            }
            if ($pout > (float) $merchant->payout_wallet) {
                throw ValidationException::withMessages([
                    "payout.$mid" => "Payout amount exceeds {$merchant->username}'s wallet.",
                ]);
            }

            $rows[] = compact('merchant', 'pin', 'pout');
            $totalPayin += $pin;
            $totalPayout += $pout;
        }

        if (! $rows) {
            throw ValidationException::withMessages(['settlement_bank_id' => 'Enter at least one amount to settle.']);
        }

        DB::transaction(function () use ($user, $bank, $rows, $totalPayin, $totalPayout) {
            $settlement = Settlement::create([
                'user_id' => $user->id,
                'settlement_bank_id' => $bank->id,
                'payin_amount' => $totalPayin,
                'payout_amount' => $totalPayout,
                'total_amount' => $totalPayin + $totalPayout,
                'status' => Settlement::STATUS_PENDING,
            ]);

            foreach ($rows as $row) {
                $settlement->items()->create([
                    'merchant_id' => $row['merchant']->id,
                    'payin_amount' => $row['pin'],
                    'payout_amount' => $row['pout'],
                ]);

                // Hold the funds: deduct now, refund if rejected.
                $row['merchant']->forceFill([
                    'payin_wallet' => (float) $row['merchant']->payin_wallet - $row['pin'],
                    'payout_wallet' => (float) $row['merchant']->payout_wallet - $row['pout'],
                    'all_wallet' => (float) $row['merchant']->all_wallet - $row['pin'] - $row['pout'],
                ])->save();
            }
        });

        return redirect()->route('settlements.index')->with('ok', 'Settlement submitted and pending approval.');
    }

    /**
     * Details popup (JSON). When staff open a pending settlement it becomes
     * "processing" so others can see someone is on it.
     */
    public function details(Request $request, Settlement $settlement): JsonResponse
    {
        $user = $request->user();
        $this->authorizeView($user, $settlement);
        $staff = $user->isStaffSide();

        if ($staff && $settlement->status === Settlement::STATUS_PENDING) {
            $claimed = Settlement::whereKey($settlement->id)
                ->where('status', Settlement::STATUS_PENDING)
                ->update([
                    'status' => Settlement::STATUS_PROCESSING,
                    'processing_by' => $user->id,
                    'processing_at' => now(),
                    'updated_at' => now(),
                ]);
            if ($claimed) {
                Activity::log('processing', 'Settlement #'.$settlement->id.' opened for processing', $settlement,
                    ['status' => [Settlement::STATUS_PENDING, Settlement::STATUS_PROCESSING]]);
            }
            $settlement->refresh();
        }

        $settlement->load('user', 'settlementBank.bank', 'items.merchant', 'processor', 'approver');
        $bank = $settlement->settlementBank;
        $money = fn ($v) => number_format((float) $v, 2);
        $canDecide = $staff && $settlement->isOpen();

        return response()->json([
            'id' => $settlement->id,
            'status' => $settlement->status,
            'status_label' => __(ucfirst($settlement->status)),
            'agent' => $settlement->user?->username,
            'agent_name' => $settlement->user?->name,
            'bank' => $bank?->bank?->name,
            'account_no' => $bank?->account_no,
            'account_name' => $bank?->fullname,
            'payin_amount' => $money($settlement->payin_amount),
            'payout_amount' => $money($settlement->payout_amount),
            'total_amount' => $money($settlement->total_amount),
            'submitted_at' => $settlement->created_at->format('Y-m-d H:i:s'),
            'processing_by' => $settlement->processor?->username,
            'processing_at' => $settlement->processing_at?->format('Y-m-d H:i:s'),
            'decided_by' => $settlement->approver?->username,
            'decided_at' => $settlement->approved_at?->format('Y-m-d H:i:s'),
            'remark' => $settlement->remark,
            'items' => $settlement->items->map(fn ($i) => [
                'merchant' => $i->merchant?->username,
                'name' => $i->merchant?->name,
                'payin' => $money($i->payin_amount),
                'payout' => $money($i->payout_amount),
                'total' => $money((float) $i->payin_amount + (float) $i->payout_amount),
            ])->values(),
            'can_decide' => $canDecide,
            'approve_url' => $canDecide ? route('settlements.approve', $settlement) : null,
            'reject_url' => $canDecide ? route('settlements.reject', $settlement) : null,
        ])->header('Cache-Control', 'no-store');
    }

    public function approve(Request $request, Settlement $settlement): RedirectResponse
    {
        abort_unless($request->user()->isStaffSide(), 403);

        $done = DB::transaction(function () use ($request, $settlement) {
            $row = Settlement::whereKey($settlement->id)->lockForUpdate()->first();
            if (! $row->isOpen()) {
                return false;
            }
            $row->forceFill([
                'status' => Settlement::STATUS_APPROVED,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'remark' => $request->input('remark') ?: $row->remark,
            ])->save();

            return true;
        });

        return back()->with('ok', $done
            ? 'Settlement #'.$settlement->id.' approved.'
            : 'Settlement #'.$settlement->id.' was already decided.');
    }

    public function reject(Request $request, Settlement $settlement): RedirectResponse
    {
        abort_unless($request->user()->isStaffSide(), 403);
        $request->validate(['remark' => ['nullable', 'string', 'max:500']]);

        // Status check and refund in one locked transaction, so a double click can't refund twice.
        $done = DB::transaction(function () use ($request, $settlement) {
            $row = Settlement::whereKey($settlement->id)->lockForUpdate()->first();
            if (! $row->isOpen()) {
                return false;
            }
            foreach ($row->items()->get() as $item) {
                $merchant = User::whereKey($item->merchant_id)->lockForUpdate()->first();
                if (! $merchant) {
                    continue;
                }
                $merchant->forceFill([
                    'payin_wallet' => (float) $merchant->payin_wallet + (float) $item->payin_amount,
                    'payout_wallet' => (float) $merchant->payout_wallet + (float) $item->payout_amount,
                    'all_wallet' => (float) $merchant->all_wallet + (float) $item->payin_amount + (float) $item->payout_amount,
                ])->save();
            }
            $row->forceFill([
                'status' => Settlement::STATUS_REJECTED,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'remark' => $request->input('remark'),
            ])->save();

            return true;
        });

        return back()->with('ok', $done
            ? 'Settlement #'.$settlement->id.' rejected and funds refunded.'
            : 'Settlement #'.$settlement->id.' was already decided.');
    }

    private function authorizeView(User $user, Settlement $settlement): void
    {
        if ($user->isStaffSide()) {
            return;
        }
        if ($user->isMerchant()) {
            abort_unless($settlement->items()->where('merchant_id', $user->id)->exists(), 403);
            return;
        }
        abort_unless($settlement->user_id === $user->id, 403);
    }

    /** Count shown on the sidebar badge. */
    public static function pendingCountFor(User $user): int
    {
        $q = Settlement::whereIn('status', [Settlement::STATUS_PENDING, Settlement::STATUS_PROCESSING]);
        (new self)->scope($q, $user);

        return $q->count();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\QuotaLog;
use App\Models\User;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Quota is what a merchant spends to submit payouts.
 *  - superadmin / admin: top up anyone (creates new quota)
 *  - customer: transfer its own quota down to its tree
 *  - customer / merchant: convert payin or payout wallet into its own quota
 */
class QuotaController extends Controller
{
    public function index(Request $request): View
    {
        $me = $request->user();
        abort_unless($this->canUse($me), 403);

        $logs = QuotaLog::with(['fromUser', 'toUser', 'creator', 'payout'])->latest('id');
        if (! $this->isAdmin($me)) {
            $tree = array_merge([$me->id], $me->descendantIds());
            $logs->where(fn ($w) => $w->whereIn('to_user_id', $tree)->orWhereIn('from_user_id', $tree));
        }
        if ($type = $request->query('type')) {
            $logs->where('type', $type);
        }

        return view('quota.index', [
            'me' => $me,
            'isAdmin' => $this->isAdmin($me),
            'canTransfer' => $me->isCustomer(),
            'canConvert' => $me->hasRate(),
            'convertSources' => $me->hasRate() ? $this->convertSourcesFor($me) : collect(),
            'recipients' => $this->recipientsFor($me),
            'logs' => $logs->paginate(20)->withQueryString(),
            'type' => $type,
        ]);
    }

    /** Admin top-up, or customer transfer. */
    public function store(Request $request): RedirectResponse
    {
        $me = $request->user();
        abort_unless($this->isAdmin($me) || $me->isCustomer(), 403);

        $data = $request->validate([
            'to_user_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $to = User::findOrFail($data['to_user_id']);
        abort_unless($this->recipientsFor($me)->contains('id', $to->id), 403, 'You cannot give quota to this user.');
        $amount = round((float) $data['amount'], 2);

        if ($this->isAdmin($me)) {
            QuotaService::topup($me, $to, $amount, $data['note'] ?? null);
            $msg = 'Topped up '.number_format($amount, 2).' quota for "'.$to->username.'".';
        } else {
            QuotaService::transfer($me, $to, $amount, $data['note'] ?? null);
            $msg = 'Transferred '.number_format($amount, 2).' quota to "'.$to->username.'".';
        }

        return redirect()->route('quota.index')->with('ok', $msg);
    }

    /** Customer / merchant: wallet -> own quota. */
    /**
     * Wallet -> quota. The quota always goes to the signed-in user; an agent may
     * draw from its own wallets or from any of its merchants' wallets.
     */
    public function convert(Request $request): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->hasRate(), 403);

        $data = $request->validate([
            'source_id' => ['nullable', 'integer'],
            'wallet' => ['required', 'in:payin,payout,all'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
        ]);
        $sourceId = (int) ($data['source_id'] ?? $me->id);
        $source = $this->convertSourcesFor($me)->firstWhere('id', $sourceId);
        if (! $source) {
            throw ValidationException::withMessages(['source_id' => 'You cannot convert from that account.']);
        }

        $amount = round((float) $data['amount'], 2);
        QuotaService::convert($me, $source, $data['wallet'], $amount);

        $from = $source->id === $me->id ? 'your' : $source->username.'\'s';
        $wallet = $data['wallet'] === 'all' ? 'wallets' : $data['wallet'].' wallet';

        return redirect()->route('quota.index')
            ->with('ok', 'Converted '.number_format($amount, 2).' from '.$from.' '.$wallet.' to your quota.');
    }

    /** Accounts whose wallets this user may convert: itself, plus an agent's merchants. */
    private function convertSourcesFor(User $me)
    {
        $cols = ['id', 'username', 'name', 'role', 'payin_wallet', 'payout_wallet', 'all_wallet'];
        $ids = [$me->id];
        if ($me->isCustomer()) {
            $ids = array_merge($ids, $me->descendantMerchantIds());
        }

        return User::whereIn('id', $ids)->orderByRaw('id = ? desc', [$me->id])->orderBy('username')->get($cols);
    }
    private function isAdmin(User $u): bool
    {
        return $u->isSuperadmin() || $u->isAdmin();
    }

    private function canUse(User $u): bool
    {
        return $this->isAdmin($u) || $u->hasRate();
    }

    /** Users this person may top up / transfer to. */
    private function recipientsFor(User $me)
    {
        $roles = [User::ROLE_CUSTOMER, User::ROLE_MERCHANT];
        if ($this->isAdmin($me)) {
            return User::whereIn('role', $roles)->orderBy('name')->get();
        }
        if ($me->isCustomer()) {
            return User::whereIn('id', $me->descendantIds() ?: [0])->whereIn('role', $roles)->orderBy('name')->get();
        }
        return collect();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\QuotaLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuotaController extends Controller
{
    /** Quota page: who can grant, to whom, and the full ledger. */
    public function index(Request $request): View
    {
        $me = $request->user();
        abort_unless($me->isSuperadmin() || $me->isCustomer(), 403);

        $recipients = $this->recipientsFor($me);

        $logs = QuotaLog::with(['fromUser', 'toUser', 'creator'])->latest('id');
        if (! $me->isSuperadmin()) {
            // A customer sees quota movements inside its own tree.
            $tree = array_merge([$me->id], $me->descendantIds());
            $logs->where(fn ($w) => $w->whereIn('to_user_id', $tree)
                ->orWhereIn('from_user_id', $tree)
                ->orWhere('created_by', $me->id));
        }

        return view('quota.index', [
            'me' => $me,
            'recipients' => $recipients,
            'logs' => $logs->paginate(10),
            'isUnlimited' => $me->isSuperadmin(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->isSuperadmin() || $me->isCustomer(), 403);

        $data = $request->validate([
            'to_user_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $recipient = User::findOrFail($data['to_user_id']);
        $amount = round((float) $data['amount'], 2);

        // Recipient must be a valid target for this granter.
        abort_unless(
            $this->recipientsFor($me)->contains('id', $recipient->id),
            403,
            'You cannot grant quota to this user.'
        );

        $fromId = null;
        if (! $me->isSuperadmin()) {
            // Non-superadmin transfers from its own balance only.
            if ($amount > (float) $me->quota) {
                throw ValidationException::withMessages([
                    'amount' => 'You can only grant up to your available quota of '.number_format($me->quota, 2).'.',
                ]);
            }
            $fromId = $me->id;
        }

        DB::transaction(function () use ($me, $recipient, $amount) {
            if (! $me->isSuperadmin()) {
                $me->decrement('quota', $amount);
            }
            $recipient->increment('quota', $amount);
        });

        QuotaLog::create([
            'from_user_id' => $fromId,
            'to_user_id' => $recipient->id,
            'created_by' => $me->id,
            'amount' => $amount,
            'to_balance_after' => $recipient->fresh()->quota,
        ]);

        return redirect()->route('quota.index')
            ->with('ok', 'Granted '.number_format($amount, 2).' quota to "'.$recipient->username.'".');
    }

    /** Users this granter may add quota to. */
    private function recipientsFor(User $me)
    {
        $roles = [User::ROLE_CUSTOMER, User::ROLE_MERCHANT];

        if ($me->isSuperadmin()) {
            return User::whereIn('role', $roles)->orderBy('name')->get();
        }

        // Customer: only its own subtree (sub-customers + merchants).
        return User::whereIn('id', $me->descendantIds() ?: [0])
            ->whereIn('role', $roles)
            ->orderBy('name')
            ->get();
    }
}

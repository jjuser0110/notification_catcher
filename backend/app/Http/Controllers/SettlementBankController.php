<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\SettlementBank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Customer Banks: a customer's own bank accounts that settlements are paid to.
 * Customers add / remove their own; staff-side see everyone's and can switch them on/off.
 */
class SettlementBankController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isCustomer() || $user->isStaffSide(), 403);

        $query = SettlementBank::with('bank', 'user')->latest('id');
        if ($user->isCustomer()) {
            $query->where('user_id', $user->id);
        } elseif ($q = $request->query('q')) {
            $query->where(fn ($w) => $w->where('account_no', 'like', "%{$q}%")
                ->orWhere('fullname', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$q}%")));
        }

        return view('settlement_banks.index', [
            'banksList' => Bank::where('is_active', true)->orderBy('name')->get(),
            'settlementBanks' => $query->paginate(20)->withQueryString(),
            'isOwner' => $user->isCustomer(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isCustomer(), 403, 'Only customers add their own banks.');

        $data = $request->validate([
            'bank_id' => ['required', 'exists:banks,id'],
            'fullname' => ['required', 'string', 'max:255'],
            'account_no' => ['required', 'string', 'max:100'],
        ]);

        SettlementBank::create($data + [
            'user_id' => $request->user()->id,
            'is_active' => true,
        ]);

        return back()->with('ok', 'Bank added. You can now use it for settlements.');
    }

    /** Staff-side: switch a customer bank on/off (off = not selectable for settlements). */
    public function toggle(Request $request, SettlementBank $settlementBank): RedirectResponse
    {
        abort_unless($request->user()->isStaffSide(), 403);
        $settlementBank->forceFill(['is_active' => ! $settlementBank->is_active])->save();

        return back()->with('ok', 'Bank '.($settlementBank->is_active ? 'enabled' : 'disabled').'.');
    }

    public function destroy(Request $request, SettlementBank $settlementBank): RedirectResponse
    {
        abort_unless($settlementBank->user_id === $request->user()->id, 403);
        $settlementBank->delete();

        return back()->with('ok', 'Bank removed.');
    }
}

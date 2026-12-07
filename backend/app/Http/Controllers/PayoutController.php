<?php

namespace App\Http\Controllers;

use App\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Payout::with('merchant', 'bank')->latest('id');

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
        ]);
    }
}

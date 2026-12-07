<?php

namespace App\Http\Controllers;

use App\Models\BankAccountRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Log of /api/get_bank_account calls: which merchant got which bank account. */
class BankAccountRequestController extends Controller
{
    public function index(Request $request): View
    {
        $query = BankAccountRequest::with('merchant', 'bankSetting.bank', 'payin')->latest('id');

        if ($q = $request->query('q')) {
            $query->where('username', 'like', "%{$q}%");
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($account = $request->query('account')) {
            $query->where('bank_setting_id', $account);
        }
        if ($date = $request->query('date')) {
            $query->whereBetween('created_at', dayRange($date));
        }

        return view('bank_requests.index', [
            'requests' => $query->paginate(20)->withQueryString(),
            'today' => BankAccountRequest::whereBetween('created_at', dayRange(today()))->count(),
            'todaySuccess' => BankAccountRequest::whereBetween('created_at', dayRange(today()))->where('status', 'success')->count(),
            'todayUsed' => BankAccountRequest::whereBetween('created_at', dayRange(today()))->whereNotNull('payin_id')->count(),
        ]);
    }
}

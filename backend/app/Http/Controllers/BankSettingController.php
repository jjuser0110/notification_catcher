<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BankSetting;
use App\Services\BankLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BankSettingController extends Controller
{
    public function index(): View
    {
        $settings = BankSetting::with('bank', 'creator')->latest('id')->paginate(20);
        // Show today's / this month's figures even if no money came in yet today.
        $settings->getCollection()->each->rollStats();

        return view('bank_settings.index', [
            'settings' => $settings,
            'banks' => Bank::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /** Money-flow ledger of one account. */
    public function logs(BankSetting $bankSetting): View
    {
        $bankSetting->load('bank');
        $bankSetting->rollStats();

        return view('bank_settings.logs', [
            'account' => $bankSetting,
            'logs' => $bankSetting->logs()->with('creator', 'payin')->latest('id')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $data['created_by'] = $request->user()->id;

        DB::transaction(function () use ($data, $request) {
            $account = BankSetting::create($data);
            BankLedger::capital($account, (float) $data['amount'], $request->user()->id);
        });

        return back()->with('ok', 'Bank account added with capital '.number_format($data['amount'], 2).'.');
    }

    public function update(Request $request, BankSetting $bankSetting): RedirectResponse
    {
        $data = $this->validateData($request);
        $newBalance = (float) $data['amount'];
        unset($data['amount']);

        $bankSetting->update($data);
        BankLedger::adjust($bankSetting, $newBalance, $request->user()->id);

        return back()->with('ok', 'Bank account updated.');
    }

    private function validateData(Request $request): array
    {
        $data = $request->validate([
            'bank_id' => ['required', 'exists:banks,id'],
            'account_no' => ['required', 'string', 'max:100'],
            'fullname' => ['required', 'string', 'max:255'],
            'amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        return [
            'bank_id' => $data['bank_id'],
            'account_no' => $data['account_no'],
            'fullname' => $data['fullname'],
            'amount' => round((float) ($data['amount'] ?? 0), 2),
            'for_payin' => $request->boolean('for_payin'),
            'for_payout' => $request->boolean('for_payout'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}

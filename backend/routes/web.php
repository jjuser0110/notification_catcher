<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\BankAccountRequestController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BankSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterSettingController;
use App\Http\Controllers\PayinController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuotaController;
use App\Http\Controllers\SettlementBankController;
use App\Http\Controllers\SettlementController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Language switcher — guests keep it in the session, users also save it on their account.
Route::post('/locale', function (\Illuminate\Http\Request $request) {
    $locale = $request->validate([
        'locale' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Http\Middleware\SetLocale::LOCALES))],
    ])['locale'];
    $request->session()->put('locale', $locale);
    $request->user()?->forceFill(['locale' => $locale])->saveQuietly();

    return back();
})->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Quota — superadmin grants any amount; customers transfer from their balance.
    Route::get('/quota', [QuotaController::class, 'index'])->name('quota.index');
    Route::post('/quota', [QuotaController::class, 'store'])->name('quota.store');
    Route::post('/quota/convert', [QuotaController::class, 'convert'])->name('quota.convert');

    // Own profile + change password.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Persist the signed-in user's light/dark theme choice.
    Route::post('/preferences/theme', function (\Illuminate\Http\Request $request) {
        $theme = $request->input('theme') === 'light' ? 'light' : 'dark';
        $request->user()->forceFill(['theme' => $theme])->save();
        return response()->json(['ok' => true, 'theme' => $theme]);
    })->name('preferences.theme');

    // -- Users (one table, filtered by role) --------------------------------
    Route::get('/users/{role}', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{role}/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users/{role}', [UserController::class, 'store'])->name('users.store');
    Route::get('/user/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/user/{user}', [UserController::class, 'update'])->name('users.update');
    Route::get('/user/{user}/credentials', [UserController::class, 'credentials'])->name('users.credentials');
    Route::post('/user/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset');
    Route::post('/user/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');

    // -- Payins -------------------------------------------------------------
    Route::get('/payins', [PayinController::class, 'index'])->name('payins.index');
    Route::get('/payin/{payin}', [PayinController::class, 'show'])->name('payins.show');
    Route::get('/payin/{payin}/details', [PayinController::class, 'details'])->name('payins.details');
    Route::post('/payin/{payin}/callback', [PayinController::class, 'callback'])
        ->middleware('throttle:10,1')->name('payins.callback');
    Route::middleware('role:superadmin,admin,staff')->group(function () {
        Route::post('/payin/{payin}/approve', [PayinController::class, 'approve'])->name('payins.approve');
        Route::post('/payin/{payin}/reject', [PayinController::class, 'reject'])->name('payins.reject');
    });

    // -- Payouts ------------------------------------------------------------
    Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
    Route::get('/payout/{payout}/details', [PayoutController::class, 'details'])->name('payouts.details');
    Route::middleware('role:superadmin,admin,staff')->group(function () {
        Route::post('/payout/{payout}/approve', [PayoutController::class, 'approve'])->name('payouts.approve');
        Route::post('/payout/{payout}/reject', [PayoutController::class, 'reject'])->name('payouts.reject');
    });

    // -- Settlements --------------------------------------------------------
    Route::get('/settlements', [SettlementController::class, 'index'])->name('settlements.index');
    Route::get('/settlements/create', [SettlementController::class, 'create'])->name('settlements.create');
    Route::get('/settlement/{settlement}/details', [SettlementController::class, 'details'])->name('settlements.details');
    Route::post('/settlements', [SettlementController::class, 'store'])->name('settlements.store');
    Route::post('/settlement/{settlement}/approve', [SettlementController::class, 'approve'])
        ->middleware('role:superadmin,admin,staff')->name('settlements.approve');
    Route::post('/settlement/{settlement}/reject', [SettlementController::class, 'reject'])
        ->middleware('role:superadmin,admin,staff')->name('settlements.reject');

    // Customer banks (a customer's own accounts that settlements are paid to)
    Route::get('/customer-banks', [SettlementBankController::class, 'index'])->name('settlement_banks.index');
    Route::post('/customer-banks', [SettlementBankController::class, 'store'])->name('settlement_banks.store');
    Route::post('/customer-bank/{settlementBank}/toggle', [SettlementBankController::class, 'toggle'])
        ->middleware('role:superadmin,admin,staff')->name('settlement_banks.toggle');
    Route::delete('/customer-bank/{settlementBank}', [SettlementBankController::class, 'destroy'])->name('settlement_banks.destroy');

    // -- Staff-side only: banks, bank accounts, master settings -------------
    Route::middleware('role:superadmin,admin,staff')->group(function () {
        Route::get('/banks', [BankController::class, 'index'])->name('banks.index');
        Route::post('/banks', [BankController::class, 'store'])->name('banks.store');
        Route::put('/bank/{bank}', [BankController::class, 'update'])->name('banks.update');

        Route::get('/bank-settings', [BankSettingController::class, 'index'])->name('bank_settings.index');
        Route::post('/bank-settings', [BankSettingController::class, 'store'])->name('bank_settings.store');
        Route::put('/bank-setting/{bankSetting}', [BankSettingController::class, 'update'])->name('bank_settings.update');
        Route::get('/bank-requests', [BankAccountRequestController::class, 'index'])->name('bank_requests.index');
        Route::get('/bank-setting/{bankSetting}/logs', [BankSettingController::class, 'logs'])->name('bank_settings.logs');
    });

    // Management: activities log (superadmin/admin) and HK public holidays (staff view, admin manage)
    Route::get('/activities', [ActivityLogController::class, 'index'])
        ->middleware('role:superadmin,admin')->name('activity.index');
    Route::middleware('role:superadmin,admin,staff')->group(function () {
        Route::get('/holidays', [HolidayController::class, 'index'])->name('holidays.index');
        Route::post('/holidays', [HolidayController::class, 'store'])->name('holidays.store');
        Route::delete('/holiday/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');
    });

    Route::middleware('role:superadmin')->group(function () {
        Route::get('/master-settings', [MasterSettingController::class, 'edit'])->name('master_settings.edit');
        Route::put('/master-settings', [MasterSettingController::class, 'update'])->name('master_settings.update');
    });

    // -- Notification Catcher (phones + messages) ---------------------------
    Route::get('/devices', [DashboardController::class, 'devices'])->name('devices');
    Route::get('/messages', [DashboardController::class, 'messages'])->name('messages');
});

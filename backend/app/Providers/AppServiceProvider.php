<?php

namespace App\Providers;

use App\Http\Controllers\SettlementController;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Load UI helpers (e.g. hpayIcon) without relying on composer's
        // "files" autoload, so they work even when dump-autoload has not
        // been re-run on the server. The file is guarded with function_exists.
        require_once app_path('Support/helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Bootstrap-style markup matches the .pagination CSS in the layout.
        Paginator::useBootstrapFour();

        // Pending badges (payin / payout / settlement) are shown to staff only,
        // so customers and merchants skip these count queries entirely.
        View::composer('layouts.sidebar', function ($view) {
            $user = auth()->user();
            $staff = $user && $user->isStaffSide();

            $view->with([
                'sidebarPending' => $staff ? SettlementController::pendingCountFor($user) : 0,
                'pendingPayins' => $staff ? \App\Models\Payin::where('status', 'pending')->count() : 0,
                'pendingPayouts' => $staff ? \App\Models\Payout::where('status', 'pending')->count() : 0,
            ]);
        });
    }
}

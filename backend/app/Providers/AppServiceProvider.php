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

        // Sidebar needs the pending-settlement badge count for the current user.
        View::composer('layouts.sidebar', function ($view) {
            $user = auth()->user();
            $view->with('sidebarPending', $user ? SettlementController::pendingCountFor($user) : 0);

            // Pending payin / payout counts, scoped to the merchants this user can see.
            $pendingPayins = $pendingPayouts = 0;
            if ($user) {
                $scope = function ($q) use ($user) {
                    if ($user->isCustomer()) {
                        $q->whereIn('user_id', $user->descendantMerchantIds() ?: [0]);
                    } elseif ($user->isMerchant()) {
                        $q->where('user_id', $user->id);
                    }
                };
                $pendingPayins = \App\Models\Payin::where('status', 'pending')->tap($scope)->count();
                $pendingPayouts = \App\Models\Payout::where('status', 'pending')->tap($scope)->count();
            }
            $view->with(compact('pendingPayins', 'pendingPayouts'));
        });
    }
}

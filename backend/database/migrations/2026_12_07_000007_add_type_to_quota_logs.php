<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * quota_logs.type:
     *   topup          admin creates quota for a user
     *   transfer       customer passes its own quota down to its tree
     *   convert_payin  user moves payin_wallet  -> quota
     *   convert_payout user moves payout_wallet -> quota
     *   payout         quota used by a payout (amount is negative)
     *   payout_refund  quota returned when a payout is rejected
     */
    public function up(): void
    {
        Schema::table('quota_logs', function (Blueprint $table) {
            $table->string('type', 20)->default('topup')->after('id');
            $table->foreignId('payout_id')->nullable()->after('created_by')->constrained('payouts')->nullOnDelete();
            $table->index(['to_user_id', 'id']);
        });

        // Existing rows: grants by a customer were transfers.
        \Illuminate\Support\Facades\DB::table('quota_logs')->whereNotNull('from_user_id')->update(['type' => 'transfer']);
    }

    public function down(): void
    {
        Schema::table('quota_logs', function (Blueprint $table) {
            $table->dropIndex(['to_user_id', 'id']);
            $table->dropConstrainedForeignId('payout_id');
            $table->dropColumn('type');
        });
    }
};

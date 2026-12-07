<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_settings', function (Blueprint $table) {
            // Rotation: the account used longest ago is handed out next.
            $table->timestamp('last_api_used_time')->nullable()->after('is_active');
            // Money-in counters (reset daily / monthly, Asia/Kuala_Lumpur).
            $table->decimal('daily_amount', 18, 2)->default(0)->after('last_api_used_time');
            $table->unsignedInteger('daily_count')->default(0)->after('daily_amount');
            $table->decimal('monthly_amount', 18, 2)->default(0)->after('daily_count');
            $table->unsignedInteger('monthly_count')->default(0)->after('monthly_amount');
            // The day the counters above belong to (used to roll them over).
            $table->date('stats_date')->nullable()->after('monthly_count');

            $table->index(['is_active', 'for_payin', 'last_api_used_time']);
        });
    }

    public function down(): void
    {
        Schema::table('bank_settings', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'for_payin', 'last_api_used_time']);
            $table->dropColumn([
                'last_api_used_time', 'daily_amount', 'daily_count',
                'monthly_amount', 'monthly_count', 'stats_date',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * On/off switches for payin and payout:
     *  - master_settings: platform-wide (off = maintenance for everyone)
     *  - users: per customer/merchant (off = that user and its tree can't use it)
     */
    public function up(): void
    {
        Schema::table('master_settings', function (Blueprint $table) {
            $table->boolean('payin_enabled')->default(true)->after('id');
            $table->boolean('payout_enabled')->default(true)->after('payin_enabled');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('payin_enabled')->default(true)->after('payout_rate');
            $table->boolean('payout_enabled')->default(true)->after('payin_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('master_settings', fn (Blueprint $t) => $t->dropColumn(['payin_enabled', 'payout_enabled']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['payin_enabled', 'payout_enabled']));
    }
};

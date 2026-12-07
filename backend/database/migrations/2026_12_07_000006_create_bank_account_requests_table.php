<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** One row per /api/get_bank_account call: which merchant got which account. */
    public function up(): void
    {
        Schema::create('bank_account_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();      // merchant
            $table->string('username')->nullable();                                              // as sent
            $table->foreignId('bank_setting_id')->nullable()->constrained('bank_settings')->nullOnDelete();
            $table->string('status', 20);              // success|failed
            $table->string('message')->nullable();     // failure reason
            $table->foreignId('payin_id')->nullable()->constrained('payins')->nullOnDelete();    // set when a payin uses it
            $table->string('ip_address', 45)->nullable();
            $table->text('request')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['bank_setting_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_account_requests');
    }
};

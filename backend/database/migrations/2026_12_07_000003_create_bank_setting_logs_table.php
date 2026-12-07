<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Money-flow ledger per bank account. The first row is the capital keyed in
     * when the account was created; every money-in (payin) adds a row after.
     */
    public function up(): void
    {
        Schema::create('bank_setting_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_setting_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                 // capital|payin|payout|adjustment
            $table->decimal('amount', 18, 2);           // signed: + in, - out
            $table->decimal('balance_before', 18, 2);
            $table->decimal('balance_after', 18, 2);
            $table->foreignId('payin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['bank_setting_id', 'id']);
        });

        // Existing accounts: record their current balance as opening capital.
        foreach (\Illuminate\Support\Facades\DB::table('bank_settings')->get() as $acc) {
            \Illuminate\Support\Facades\DB::table('bank_setting_logs')->insert([
                'bank_setting_id' => $acc->id,
                'type' => 'capital',
                'amount' => $acc->amount,
                'balance_before' => 0,
                'balance_after' => $acc->amount,
                'note' => 'Opening capital',
                'created_by' => $acc->created_by,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_setting_logs');
    }
};

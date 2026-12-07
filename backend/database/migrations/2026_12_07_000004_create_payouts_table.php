<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();   // merchant
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->string('transaction_no')->unique();
            $table->string('reference_no');
            $table->string('bank_code', 20);
            $table->string('bank_account', 100);
            $table->string('bank_owner_name');
            $table->decimal('amount', 18, 2);
            $table->string('player')->nullable();
            $table->string('callback_url', 1000)->nullable();
            $table->string('redirect_url', 1000)->nullable();
            $table->text('qr_string')->nullable();
            $table->longText('request')->nullable();
            $table->longText('response')->nullable();
            $table->string('status', 20)->default('pending');   // pending|success|failed|cancelled
            $table->decimal('rate', 5, 2)->nullable();          // payout fee %
            $table->decimal('fee', 18, 2)->nullable();
            $table->timestamp('approved_date')->nullable();
            $table->longText('callback_response')->nullable();
            $table->string('notify_status', 20)->nullable();
            $table->unsignedInteger('callback_attempt')->default(0);
            $table->string('ip_address', 45)->nullable();
            $table->foreignId('manual_update_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'reference_no']);
            $table->index(['user_id', 'status']);
            $table->index('created_at');
        });

        // A merchant's payin reference must be unique too.
        Schema::table('payins', function (Blueprint $table) {
            $table->unique(['user_id', 'reference_no']);
        });
    }

    public function down(): void
    {
        Schema::table('payins', fn (Blueprint $t) => $t->dropUnique(['user_id', 'reference_no']));
        Schema::dropIfExists('payouts');
    }
};

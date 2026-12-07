<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Settlement flow: pending -> processing (a staff member opened it) -> approved | rejected.
 * processing_by / processing_at record who picked it up and when.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settlements', function (Blueprint $table) {
            $table->foreignId('processing_by')->nullable()->after('remark')->constrained('users')->nullOnDelete();
            $table->timestamp('processing_at')->nullable()->after('processing_by');
        });
    }

    public function down(): void
    {
        Schema::table('settlements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('processing_by');
            $table->dropColumn('processing_at');
        });
    }
};

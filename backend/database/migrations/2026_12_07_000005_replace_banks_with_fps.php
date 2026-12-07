<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MALAYSIAN = [
        'Maybank', 'CIMB Bank', 'Public Bank', 'Hong Leong Bank', 'RHB Bank',
        'AmBank', 'Bank Islam', 'Bank Rakyat', 'Affin Bank', 'Alliance Bank',
        'OCBC Bank', 'HSBC Bank', 'Standard Chartered', 'UOB Bank', 'Agrobank',
    ];

    public function up(): void
    {
        $ids = DB::table('banks')->whereIn('name', self::MALAYSIAN)->pluck('id');

        // Delete the unused ones; any still linked to a bank account are only
        // switched off so those accounts (and their history) aren't cascaded away.
        $used = DB::table('bank_settings')->whereIn('bank_id', $ids)->distinct()->pluck('bank_id');
        DB::table('banks')->whereIn('id', $ids->diff($used))->delete();
        DB::table('banks')->whereIn('id', $used)->update(['is_active' => false, 'updated_at' => now()]);

        DB::table('banks')->updateOrInsert(
            ['name' => 'FPS'],
            ['code' => '935', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        );
    }

    public function down(): void
    {
        // Data migration — not reversed.
    }
};

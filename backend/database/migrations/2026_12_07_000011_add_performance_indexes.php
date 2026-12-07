<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the high-volume tables, matched to how the app filters and sorts.
 * On InnoDB every secondary index also carries the primary key, so an index on
 * (status) already serves "where status = ? order by id desc".
 */
return new class extends Migration
{
    /** table => [index name => columns] */
    private array $indexes = [
        'payins' => [
            'payins_status_index' => ['status'],                                   // pending list, sidebar badge
            'payins_status_approved_date_index' => ['status', 'approved_date'],    // dashboard: success today
            'payins_user_id_id_index' => ['user_id', 'id'],                        // merchant's own list
            'payins_reference_no_index' => ['reference_no'],                       // exact reference lookups
        ],
        'payouts' => [
            'payouts_status_index' => ['status'],
            'payouts_status_approved_date_index' => ['status', 'approved_date'],
            'payouts_user_id_id_index' => ['user_id', 'id'],
            'payouts_reference_no_index' => ['reference_no'],
        ],
        'payin_logs' => [
            'payin_logs_user_id_id_index' => ['user_id', 'id'],                    // a user's earnings history
        ],
        'quota_logs' => [
            'quota_logs_type_index' => ['type'],                                   // history type filter
            'quota_logs_payout_id_type_index' => ['payout_id', 'type'],            // charge / refund checks
            'quota_logs_from_user_id_id_index' => ['from_user_id', 'id'],
        ],
        'activity_logs' => [
            'activity_logs_action_index' => ['action'],                            // action filter
        ],
        'login_logs' => [
            'login_logs_logout_at_last_seen_at_index' => ['logout_at', 'last_seen_at'], // online now
            'login_logs_login_at_index' => ['login_at'],                           // date filter
        ],
        'bank_account_requests' => [
            'bank_account_requests_status_created_at_index' => ['status', 'created_at'],
            'bank_account_requests_created_at_index' => ['created_at'],
        ],
        'bank_setting_logs' => [
            'bank_setting_logs_type_index' => ['type'],
        ],
        'settlements' => [
            'settlements_created_at_index' => ['created_at'],
        ],
        'users' => [
            'users_parent_id_role_index' => ['parent_id', 'role'],                 // tree / merchant lookups
            'users_role_is_active_index' => ['role', 'is_active'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $list) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($list as $name => $columns) {
                if (Schema::hasIndex($table, $name) || ! Schema::hasColumns($table, $columns)) {
                    continue;
                }
                Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $list) {
            foreach (array_keys($list) as $name) {
                if (! Schema::hasTable($table) || ! Schema::hasIndex($table, $name)) {
                    continue;
                }
                try {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                } catch (\Illuminate\Database\QueryException $e) {
                    // MySQL drops its own foreign-key index once a composite index covers the
                    // column, so a composite like (payout_id, type) now backs the FK and must stay.
                    if (! str_contains($e->getMessage(), 'foreign key')) {
                        throw $e;
                    }
                }
            }
        }
    }
};

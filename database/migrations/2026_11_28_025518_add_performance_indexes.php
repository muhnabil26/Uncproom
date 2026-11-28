<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive performance indexes (Phase 4, Stage A).
 *
 * No table structure or data changes — only new secondary indexes.
 * Guards via hasIndex() keep the migration re-runnable; down() drops
 * exactly the indexes created here. Pre-existing indexes are untouched.
 * Note: InnoDB re-points the room_id FK at the composite index while it
 * exists, so down() temporarily re-creates the FK on the original
 * single-column index around the composite drop (no data impact).
 *
 * Rationale (see .opencode/plan/performance-audit-phase-4.md):
 * - reservations.reservation_date / (room_id, reservation_date):
 *   calendar month/week/day range queries, double-booking conflict checks,
 *   report date filters (EXPLAIN before: type=ALL full scan).
 * - reservations.created_at: latest() ordering on reservation lists/dashboards.
 * - reservations.expire_at: scheduled expire-pending job filters on it.
 * - notifications(notifiable_type, notifiable_id, read_at): unread counts
 *   and recent-unread queries filter on read_at after the notifiable pair.
 * - users.is_verified: pending/rejected student verification lists.
 * - maintenance_reports.created_at: createAtomic() date filter + latest().
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('reservations', 'reservations_room_id_reservation_date_index')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->index(['room_id', 'reservation_date'], 'reservations_room_id_reservation_date_index');
            });
        }

        if (! Schema::hasIndex('reservations', 'reservations_reservation_date_index')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->index('reservation_date', 'reservations_reservation_date_index');
            });
        }

        if (! Schema::hasIndex('reservations', 'reservations_created_at_index')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->index('created_at', 'reservations_created_at_index');
            });
        }

        if (! Schema::hasIndex('reservations', 'reservations_expire_at_index')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->index('expire_at', 'reservations_expire_at_index');
            });
        }

        if (! Schema::hasIndex('notifications', 'notifications_notifiable_type_notifiable_id_read_at_index')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->index(
                    ['notifiable_type', 'notifiable_id', 'read_at'],
                    'notifications_notifiable_type_notifiable_id_read_at_index'
                );
            });
        }

        if (! Schema::hasIndex('users', 'users_is_verified_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('is_verified', 'users_is_verified_index');
            });
        }

        if (! Schema::hasIndex('maintenance_reports', 'maintenance_reports_created_at_index')) {
            Schema::table('maintenance_reports', function (Blueprint $table) {
                $table->index('created_at', 'maintenance_reports_created_at_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('maintenance_reports', 'maintenance_reports_created_at_index')) {
            Schema::table('maintenance_reports', function (Blueprint $table) {
                $table->dropIndex('maintenance_reports_created_at_index');
            });
        }

        if (Schema::hasIndex('users', 'users_is_verified_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('users_is_verified_index');
            });
        }

        if (Schema::hasIndex('notifications', 'notifications_notifiable_type_notifiable_id_read_at_index')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropIndex('notifications_notifiable_type_notifiable_id_read_at_index');
            });
        }

        if (Schema::hasIndex('reservations', 'reservations_created_at_index')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->dropIndex('reservations_created_at_index');
            });
        }

        if (Schema::hasIndex('reservations', 'reservations_expire_at_index')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->dropIndex('reservations_expire_at_index');
            });
        }

        if (Schema::hasIndex('reservations', 'reservations_reservation_date_index')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->dropIndex('reservations_reservation_date_index');
            });
        }

        // InnoDB re-points the room_id foreign key at the composite index once
        // it exists, which blocks dropping it (error 1553). Re-point the FK
        // back to the original single-column index, drop the composite, then
        // restore the identical FK constraint.
        if (Schema::hasIndex('reservations', 'reservations_room_id_reservation_date_index')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->dropForeign('reservations_room_id_foreign');
            });

            Schema::table('reservations', function (Blueprint $table) {
                $table->dropIndex('reservations_room_id_reservation_date_index');
            });

            Schema::table('reservations', function (Blueprint $table) {
                $table->foreign('room_id', 'reservations_room_id_foreign')
                    ->references('id')
                    ->on('rooms')
                    ->cascadeOnDelete();
            });
        }
    }
};

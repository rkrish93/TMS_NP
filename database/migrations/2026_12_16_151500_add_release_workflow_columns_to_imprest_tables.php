<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('institution_imprest_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('institution_imprest_requests', 'approved_amount')) {
                $table->decimal('approved_amount', 15, 2)->nullable()->after('recommended_amount');
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'release_cheque_number')) {
                $table->string('release_cheque_number', 100)->nullable()->after('admin_remarks');
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'release_cheque_date')) {
                $table->date('release_cheque_date')->nullable()->after('release_cheque_number');
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'release_submitted_by_user_id')) {
                $table->unsignedBigInteger('release_submitted_by_user_id')->nullable()->after('release_cheque_date');
                $table->foreign('release_submitted_by_user_id', 'iir_rel_sub_user_fk')
                    ->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'release_submitted_at')) {
                $table->timestamp('release_submitted_at')->nullable()->after('release_submitted_by_user_id');
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'release_remarks')) {
                $table->text('release_remarks')->nullable()->after('release_submitted_at');
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'release_approved_by_user_id')) {
                $table->unsignedBigInteger('release_approved_by_user_id')->nullable()->after('release_remarks');
                $table->foreign('release_approved_by_user_id', 'iir_rel_app_user_fk')
                    ->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'release_approved_at')) {
                $table->timestamp('release_approved_at')->nullable()->after('release_approved_by_user_id');
            }
        });

        Schema::table('institution_imprest_request_items', function (Blueprint $table) {
            if (!Schema::hasColumn('institution_imprest_request_items', 'approved_amount')) {
                $table->decimal('approved_amount', 15, 2)->nullable()->after('recommended_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('institution_imprest_request_items', function (Blueprint $table) {
            if (Schema::hasColumn('institution_imprest_request_items', 'approved_amount')) {
                $table->dropColumn('approved_amount');
            }
        });

        Schema::table('institution_imprest_requests', function (Blueprint $table) {
            if (Schema::hasColumn('institution_imprest_requests', 'release_approved_by_user_id')) {
                $table->dropForeign('iir_rel_app_user_fk');
            }
            if (Schema::hasColumn('institution_imprest_requests', 'release_submitted_by_user_id')) {
                $table->dropForeign('iir_rel_sub_user_fk');
            }
            $cols = array_filter([
                'approved_amount',
                'release_cheque_number',
                'release_cheque_date',
                'release_submitted_by_user_id',
                'release_submitted_at',
                'release_remarks',
                'release_approved_by_user_id',
                'release_approved_at',
            ], fn($c) => Schema::hasColumn('institution_imprest_requests', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

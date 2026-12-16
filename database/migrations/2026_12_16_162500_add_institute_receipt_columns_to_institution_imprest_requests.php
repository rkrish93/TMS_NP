<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('institution_imprest_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('institution_imprest_requests', 'receipt_number')) {
                $table->string('receipt_number', 100)->nullable()->after('release_approved_at');
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'received_date')) {
                $table->date('received_date')->nullable()->after('receipt_number');
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'received_by_user_id')) {
                $table->unsignedBigInteger('received_by_user_id')->nullable()->after('received_date');
                $table->foreign('received_by_user_id', 'iir_rec_by_user_fk')
                    ->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'received_at')) {
                $table->timestamp('received_at')->nullable()->after('received_by_user_id');
            }
            if (!Schema::hasColumn('institution_imprest_requests', 'receipt_remarks')) {
                $table->text('receipt_remarks')->nullable()->after('received_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('institution_imprest_requests', function (Blueprint $table) {
            if (Schema::hasColumn('institution_imprest_requests', 'received_by_user_id')) {
                $table->dropForeign('iir_rec_by_user_fk');
            }
            $cols = array_filter([
                'receipt_number',
                'received_date',
                'received_by_user_id',
                'received_at',
                'receipt_remarks',
            ], fn($c) => Schema::hasColumn('institution_imprest_requests', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

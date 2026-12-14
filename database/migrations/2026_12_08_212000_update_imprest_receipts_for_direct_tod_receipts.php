<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1. Make imprest_request_id nullable so TOD receipts can be recorded directly without a requisition
        DB::statement("ALTER TABLE imprest_receipts MODIFY COLUMN imprest_request_id BIGINT UNSIGNED NULL");

        // 2. Add direct TOD receipt fields: financial_year_id, receipt_number, imprest_type_id, imprest_sub_type_id
        Schema::table('imprest_receipts', function (Blueprint $table) {
            if (!Schema::hasColumn('imprest_receipts', 'financial_year_id')) {
                $table->foreignId('financial_year_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('financial_years')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('imprest_receipts', 'receipt_number')) {
                $table->string('receipt_number', 100)
                    ->nullable()
                    ->unique()
                    ->after('reference_no');
            }

            if (!Schema::hasColumn('imprest_receipts', 'imprest_type_id')) {
                $table->foreignId('imprest_type_id')
                    ->nullable()
                    ->after('receipt_number')
                    ->constrained('tod_imprest_types')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('imprest_receipts', 'imprest_sub_type_id')) {
                $table->foreignId('imprest_sub_type_id')
                    ->nullable()
                    ->after('imprest_type_id')
                    ->constrained('tod_imprest_types')
                    ->nullOnDelete();
            }
        });

        // 3. Backfill existing receipts from linked imprest_requests if present
        $activeFyId = DB::table('financial_years')->where('is_active', true)->value('id')
            ?? DB::table('financial_years')->value('id');
        $defaultTypeId = DB::table('tod_imprest_types')
            ->whereNull('parent_id')
            ->where('code', 'RECURRENT')
            ->value('id');

        $existingReceipts = DB::table('imprest_receipts')->get();
        foreach ($existingReceipts as $receipt) {
            $req = $receipt->imprest_request_id
                ? DB::table('imprest_requests')->where('id', $receipt->imprest_request_id)->first()
                : null;

            $updates = [];
            if (empty($receipt->financial_year_id)) {
                $updates['financial_year_id'] = $req?->financial_year_id ?? $activeFyId;
            }
            if (empty($receipt->receipt_number)) {
                $updates['receipt_number'] = 'RCPT/' . date('Y', strtotime($receipt->received_at ?? 'now')) . '/' . str_pad((string) $receipt->id, 4, '0', STR_PAD_LEFT);
            }
            if (empty($receipt->imprest_type_id)) {
                $updates['imprest_type_id'] = $req?->imprest_type_id ?? $defaultTypeId;
            }
            if (empty($receipt->imprest_sub_type_id) && $req?->imprest_sub_type_id) {
                $updates['imprest_sub_type_id'] = $req->imprest_sub_type_id;
            }

            if (!empty($updates)) {
                DB::table('imprest_receipts')->where('id', $receipt->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        Schema::table('imprest_receipts', function (Blueprint $table) {
            if (Schema::hasColumn('imprest_receipts', 'imprest_sub_type_id')) {
                $table->dropForeign(['imprest_sub_type_id']);
                $table->dropColumn('imprest_sub_type_id');
            }
            if (Schema::hasColumn('imprest_receipts', 'imprest_type_id')) {
                $table->dropForeign(['imprest_type_id']);
                $table->dropColumn('imprest_type_id');
            }
            if (Schema::hasColumn('imprest_receipts', 'receipt_number')) {
                $table->dropUnique(['receipt_number']);
                $table->dropColumn('receipt_number');
            }
            if (Schema::hasColumn('imprest_receipts', 'financial_year_id')) {
                $table->dropForeign(['financial_year_id']);
                $table->dropColumn('financial_year_id');
            }
        });
    }
};

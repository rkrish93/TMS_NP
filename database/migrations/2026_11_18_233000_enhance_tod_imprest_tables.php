<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1. Alter imprest_requests status column from enum to varchar to avoid doctrine/dbal requirement
        DB::statement("ALTER TABLE imprest_requests MODIFY COLUMN status VARCHAR(40) NOT NULL DEFAULT 'pending'");

        // 2. Add extra tracking fields to imprest_requests (Requisition to TOD)
        Schema::table('imprest_requests', function (Blueprint $table) {
            $table->text('description')->nullable()->after('requested_amount');
            $table->foreignId('created_by_user_id')->nullable()->after('description')->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->after('created_by_user_id')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by_user_id');
            $table->text('remarks')->nullable()->after('approved_at');
        });

        // 3. Add extra tracking fields to imprest_receipts (Receipts from TOD)
        Schema::table('imprest_receipts', function (Blueprint $table) {
            $table->string('receipt_method')->nullable()->after('received_amount'); // CBSL RTGS, BOC Treasury Credit, Cheque
            $table->string('bank_name')->nullable()->after('receipt_method');
            $table->string('account_number')->nullable()->after('bank_name');
            $table->foreignId('received_by_user_id')->nullable()->after('account_number')->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable()->after('received_at');
        });
    }

    public function down(): void
    {
        Schema::table('imprest_receipts', function (Blueprint $table) {
            $table->dropForeign(['received_by_user_id']);
            $table->dropColumn(['receipt_method', 'bank_name', 'account_number', 'received_by_user_id', 'remarks']);
        });

        Schema::table('imprest_requests', function (Blueprint $table) {
            $table->dropForeign(['created_by_user_id']);
            $table->dropForeign(['approved_by_user_id']);
            $table->dropColumn(['description', 'created_by_user_id', 'approved_by_user_id', 'approved_at', 'remarks']);
        });

        DB::statement("ALTER TABLE imprest_requests MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'partial') NOT NULL DEFAULT 'pending'");
    }
};

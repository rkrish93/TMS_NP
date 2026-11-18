<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1. Modify status column in institution_imprest_requests from enum to varchar
        // Using raw SQL to avoid doctrine/dbal dependency
        DB::statement("ALTER TABLE institution_imprest_requests MODIFY COLUMN status VARCHAR(40) NOT NULL DEFAULT 'submitted'");
        DB::statement("ALTER TABLE approval_history MODIFY COLUMN action VARCHAR(40) NOT NULL");

        Schema::table('institution_imprest_requests', function (Blueprint $table) {
            // Request purpose and creator
            $table->text('description')->nullable()->after('requested_amount');
            $table->foreignId('created_by_user_id')->nullable()->after('description')->constrained('users')->nullOnDelete();

            // Step 2: Institute Admin certification
            $table->foreignId('certified_by_user_id')->nullable()->after('created_by_user_id')->constrained('users')->nullOnDelete();
            $table->timestamp('certified_at')->nullable()->after('certified_by_user_id');
            $table->text('certifier_remarks')->nullable()->after('certified_at');

            // Step 3: Treasury User availability verification
            $table->foreignId('verified_by_user_id')->nullable()->after('certifier_remarks')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by_user_id');
            $table->decimal('available_balance_at_verification', 15, 2)->nullable()->after('verified_at');
            $table->decimal('recommended_amount', 15, 2)->nullable()->after('available_balance_at_verification');
            $table->text('verifier_remarks')->nullable()->after('recommended_amount');

            // Step 4: Treasury Admin approval & issue
            $table->foreignId('approved_by_user_id')->nullable()->after('verifier_remarks')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by_user_id');
            $table->text('admin_remarks')->nullable()->after('approved_at');

            // Rejection tracking
            $table->foreignId('rejected_by_user_id')->nullable()->after('admin_remarks')->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable()->after('rejected_by_user_id');
            $table->text('rejection_reason')->nullable()->after('rejected_at');
        });

        // 2. Enhance institution_imprest_distributions
        Schema::table('institution_imprest_distributions', function (Blueprint $table) {
            $table->foreignId('issued_by_user_id')->nullable()->after('released_amount')->constrained('users')->nullOnDelete();
            $table->string('payment_method')->nullable()->after('payment_reference');
            $table->string('bank_name')->nullable()->after('payment_method');
            $table->string('account_number')->nullable()->after('bank_name');
            $table->text('remarks')->nullable()->after('released_at');
        });
    }

    public function down(): void
    {
        Schema::table('institution_imprest_distributions', function (Blueprint $table) {
            $table->dropForeign(['issued_by_user_id']);
            $table->dropColumn(['issued_by_user_id', 'payment_method', 'bank_name', 'account_number', 'remarks']);
        });

        Schema::table('institution_imprest_requests', function (Blueprint $table) {
            $table->dropForeign(['created_by_user_id']);
            $table->dropForeign(['certified_by_user_id']);
            $table->dropForeign(['verified_by_user_id']);
            $table->dropForeign(['approved_by_user_id']);
            $table->dropForeign(['rejected_by_user_id']);

            $table->dropColumn([
                'description',
                'created_by_user_id',
                'certified_by_user_id',
                'certified_at',
                'certifier_remarks',
                'verified_by_user_id',
                'verified_at',
                'available_balance_at_verification',
                'recommended_amount',
                'verifier_remarks',
                'approved_by_user_id',
                'approved_at',
                'admin_remarks',
                'rejected_by_user_id',
                'rejected_at',
                'rejection_reason',
            ]);
        });

        DB::statement("ALTER TABLE institution_imprest_requests MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'partial') NOT NULL DEFAULT 'pending'");
    }
};

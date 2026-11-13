<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Budget Allocations
        Schema::table('budget_allocations', function (Blueprint $table) {
            $table->text('description')->nullable()->after('reference_no');
            $table->text('remarks')->nullable()->after('description');
            $table->enum('status', ['draft','submitted','under_review','approved','rejected','cancelled'])
                ->default('draft')
                ->after('remarks');
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete()->after('status');
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete()->after('created_by_user_id');
            $table->timestamp('approved_at')->nullable()->after('approved_by_user_id');
        });

        // Supplementary Allocations
        Schema::table('supplementary_allocations', function (Blueprint $table) {
            $table->text('description')->nullable()->after('reference_no');
            $table->text('remarks')->nullable()->after('description');
            $table->enum('status', ['draft','submitted','under_review','approved','rejected','cancelled'])
                ->default('draft')
                ->after('remarks');
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete()->after('status');
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete()->after('created_by_user_id');
            $table->timestamp('approved_at')->nullable()->after('approved_by_user_id');
            $table->string('document_path')->nullable()->after('approved_at'); // supporting document
        });

        // Allocation Distributions
        Schema::table('allocation_distributions', function (Blueprint $table) {
            $table->text('description')->nullable()->after('reference_no');
            $table->text('remarks')->nullable()->after('description');
            $table->enum('status', ['draft','submitted','under_review','approved','rejected','cancelled'])
                ->default('draft')
                ->after('remarks');
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete()->after('status');
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete()->after('created_by_user_id');
            $table->timestamp('approved_at')->nullable()->after('approved_by_user_id');
        });

        // Allocation Revisions (no status needed – they are always approved via the service)
        Schema::table('allocation_revisions', function (Blueprint $table) {
            $table->text('description')->nullable()->after('revised_at');
            $table->text('remarks')->nullable()->after('description');
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete()->after('remarks');
        });
    }

    public function down(): void
    {
        Schema::table('budget_allocations', function (Blueprint $table) {
            $table->dropColumn(['description','remarks','status','created_by_user_id','approved_by_user_id','approved_at']);
        });
        Schema::table('supplementary_allocations', function (Blueprint $table) {
            $table->dropColumn(['description','remarks','status','created_by_user_id','approved_by_user_id','approved_at','document_path']);
        });
        Schema::table('allocation_distributions', function (Blueprint $table) {
            $table->dropColumn(['description','remarks','status','created_by_user_id','approved_by_user_id','approved_at']);
        });
        Schema::table('allocation_revisions', function (Blueprint $table) {
            $table->dropColumn(['description','remarks','created_by_user_id']);
        });
    }
};
?>

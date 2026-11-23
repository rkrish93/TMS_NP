<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('provincial_grant_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_year_id')->constrained('financial_years')->cascadeOnDelete();
            $table->string('grant_type', 50); // BLOCK_GRANT, PSDG, CBG, OTHER_APPROVED, CUSTOM
            $table->string('grant_name', 150);
            $table->decimal('amount', 16, 2);
            $table->string('statute_reference', 100)->nullable();
            $table->string('circular_reference', 100)->nullable();
            $table->date('allocation_date')->default(now()->toDateString());
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 30)->default('approved'); // draft, submitted, approved, rejected
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['financial_year_id', 'grant_type'], 'unique_fy_grant_type');
        });

        Schema::table('budget_allocations', function (Blueprint $table) {
            $table->string('grant_type', 50)->nullable()->after('financial_head_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('budget_allocations', function (Blueprint $table) {
            $table->dropColumn('grant_type');
        });

        Schema::dropIfExists('provincial_grant_allocations');
    }
};

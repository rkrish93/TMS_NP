<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->enum('type', [
                'budget_allocation',
                'supplementary_allocation',
                'allocation_revision',
                'allocation_distribution',
                'imprest_request',
                'imprest_receipt',
                'institution_imprest_request',
                'institution_imprest_distribution',
            ]);
            $table->decimal('amount', 15, 2);
            $table->unsignedBigInteger('related_id');
            $table->string('reference_no')->unique();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
?>

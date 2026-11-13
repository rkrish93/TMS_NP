<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('allocation_distributions', function (Blueprint $table) {
            $table->enum('source_type', ['budget','supplementary'])
                ->after('financial_head_id');
            $table->unsignedBigInteger('source_allocation_id')
                ->after('source_type');
            $table->foreign('source_allocation_id')
                ->references('id')
                ->on('budget_allocations')
                ->onDelete('cascade');
            // Note: for supplementary allocations we will handle via application logic; DB cannot enforce both.
        });
    }

    public function down(): void
    {
        Schema::table('allocation_distributions', function (Blueprint $table) {
            $table->dropForeign(['source_allocation_id']);
            $table->dropColumn(['source_type', 'source_allocation_id']);
        });
    }
};
?>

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
        Schema::create('budget_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_year_id')->constrained('financial_years');
            $table->foreignId('vote_id')->constrained('votes');
            $table->foreignId('financial_head_id')->constrained('financial_heads');
            $table->decimal('amount', 15, 2);
            $table->string('reference_no')->unique();
            $table->date('recorded_at');
            $table->timestamps();
            
            $table->unique(['financial_year_id', 'vote_id', 'financial_head_id'], 'budget_unique_per_fy_vote_head');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budget_allocations');
    }
};
?>

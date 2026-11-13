<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('allocation_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_allocation_id')->constrained('budget_allocations');
            $table->decimal('revised_amount', 15, 2);
            $table->string('reason');
            $table->date('revised_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allocation_revisions');
    }
};
?>

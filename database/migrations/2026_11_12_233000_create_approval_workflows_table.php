<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('transaction_type', [
                'budget_allocation',
                'supplementary_allocation',
                'allocation_distribution',
                'imprest_request',
                'imprest_receipt',
                'institution_imprest_request',
                'institution_imprest_distribution',
            ]);
            $table->unsignedInteger('step_order');
            $table->foreignId('role_id')->constrained('roles'); // role that can act at this step
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_workflows');
    }
};
?>

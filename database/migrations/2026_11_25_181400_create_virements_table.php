<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('virements')) {
            Schema::create('virements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('financial_year_id')->constrained('financial_years')->onDelete('cascade');
                $table->foreignId('vote_id')->constrained('votes')->onDelete('cascade');
                $table->foreignId('financial_head_id')->nullable()->constrained('financial_heads')->nullOnDelete();
                $table->string('type')->default('surrender_to_treasury'); // surrender_to_treasury, virement_out, virement_in
                $table->decimal('amount', 15, 2);
                $table->string('reference_no')->nullable();
                $table->text('reason')->nullable();
                $table->string('status')->default('approved');
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('transacted_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('virements');
    }
};


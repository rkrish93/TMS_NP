<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('supplementary_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_year_id')->constrained('financial_years');
            $table->foreignId('vote_id')->constrained('votes');
            $table->foreignId('financial_head_id')->constrained('financial_heads');
            $table->enum('source', ['treasury', 'ministry']);
            $table->foreignId('ministry_id')->nullable()->constrained('ministries');
            $table->decimal('amount', 15, 2);
            $table->string('reference_no')->unique();
            $table->date('received_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplementary_allocations');
    }
};
?>

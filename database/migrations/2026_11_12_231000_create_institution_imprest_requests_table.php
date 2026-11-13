<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('institution_imprest_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions');
            $table->foreignId('financial_year_id')->constrained('financial_years');
            $table->foreignId('vote_id')->constrained('votes');
            $table->foreignId('financial_head_id')->constrained('financial_heads');
            $table->unsignedTinyInteger('month');
            $table->decimal('requested_amount', 15, 2);
            $table->enum('status', ['pending', 'approved', 'rejected', 'partial']);
            $table->string('reference_no')->unique();
            $table->date('submitted_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institution_imprest_requests');
    }
};
?>

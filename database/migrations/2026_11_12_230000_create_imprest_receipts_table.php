<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('imprest_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('imprest_request_id')->constrained('imprest_requests');
            $table->decimal('received_amount', 15, 2);
            $table->string('reference_no')->unique();
            $table->date('received_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imprest_receipts');
    }
};
?>

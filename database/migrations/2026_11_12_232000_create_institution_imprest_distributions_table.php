<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('institution_imprest_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_imprest_request_id')->constrained('institution_imprest_requests', 'id', 'inst_imp_dist_req_id_fk');
            $table->decimal('released_amount', 15, 2);
            $table->string('payment_reference')->unique();
            $table->date('released_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institution_imprest_distributions');
    }
};
?>

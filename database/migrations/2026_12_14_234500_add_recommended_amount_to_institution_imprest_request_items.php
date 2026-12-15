<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('institution_imprest_request_items', function (Blueprint $table) {
            if (!Schema::hasColumn('institution_imprest_request_items', 'recommended_amount')) {
                $table->decimal('recommended_amount', 15, 2)->nullable()->after('requested_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('institution_imprest_request_items', function (Blueprint $table) {
            if (Schema::hasColumn('institution_imprest_request_items', 'recommended_amount')) {
                $table->dropColumn('recommended_amount');
            }
        });
    }
};

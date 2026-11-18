<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tod_imprest_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('tod_imprest_types')->nullOnDelete();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('category')->default('recurrent'); // recurrent, capital, line_ministry_capital, other
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('imprest_requests', function (Blueprint $table) {
            $table->foreignId('imprest_type_id')->nullable()->after('financial_head_id')->constrained('tod_imprest_types')->nullOnDelete();
            $table->foreignId('imprest_sub_type_id')->nullable()->after('imprest_type_id')->constrained('tod_imprest_types')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('imprest_requests', function (Blueprint $table) {
            $table->dropForeign(['imprest_type_id']);
            $table->dropForeign(['imprest_sub_type_id']);
            $table->dropColumn(['imprest_type_id', 'imprest_sub_type_id']);
        });

        Schema::dropIfExists('tod_imprest_types');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Add active flag to master tables
        Schema::table('financial_years', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('end_date');
        });
        Schema::table('votes', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('description');
        });
        Schema::table('financial_heads', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('description');
        });
        Schema::table('institutions', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('address');
        });
        Schema::table('ministries', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('financial_years', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
        Schema::table('votes', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
        Schema::table('financial_heads', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
        Schema::table('institutions', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
        Schema::table('ministries', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
?>

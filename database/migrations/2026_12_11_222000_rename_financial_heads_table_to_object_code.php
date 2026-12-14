<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('financial_heads') && !Schema::hasTable('object_code')) {
            Schema::rename('financial_heads', 'object_code');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('object_code') && !Schema::hasTable('financial_heads')) {
            Schema::rename('object_code', 'financial_heads');
        }
    }
};

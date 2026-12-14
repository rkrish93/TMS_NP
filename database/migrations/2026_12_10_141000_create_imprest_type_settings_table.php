<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('imprest_type_settings')) {
            Schema::create('imprest_type_settings', function (Blueprint $table) {
                $table->id();
                $table->string('category', 30)->index(); // recurrent, capital, line_ministry
                $table->foreignId('sub_project_id')
                    ->nullable()
                    ->constrained('sub_projects')
                    ->nullOnDelete();
                $table->string('object_code', 20)->nullable()->index();
                $table->string('name', 255);
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by_user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('imprest_type_settings');
    }
};

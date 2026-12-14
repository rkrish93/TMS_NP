<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Make vote_id and financial_head_id nullable on institution_imprest_requests (e.g. for Line Ministry or multi-item requests)
        DB::statement("ALTER TABLE institution_imprest_requests MODIFY COLUMN vote_id BIGINT UNSIGNED NULL");
        DB::statement("ALTER TABLE institution_imprest_requests MODIFY COLUMN financial_head_id BIGINT UNSIGNED NULL");

        Schema::table('institution_imprest_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('institution_imprest_requests', 'request_type')) {
                $table->string('request_type', 30)->nullable()->index()->after('financial_head_id'); // recurrent, capital, line_ministry
            }
        });

        Schema::dropIfExists('institution_imprest_request_items');

        Schema::create('institution_imprest_request_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('institution_imprest_request_id');
            $table->unsignedBigInteger('imprest_type_setting_id')->nullable();
            $table->string('request_type', 30)->index(); // recurrent, capital, line_ministry
            $table->unsignedBigInteger('sub_project_id')->nullable();
            $table->string('object_code', 20)->nullable();
            $table->string('item_name', 255);
            $table->decimal('available_balance', 15, 2)->default(0);
            $table->decimal('requested_amount', 15, 2);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('institution_imprest_request_id', 'iiri_req_id_fk')
                ->references('id')->on('institution_imprest_requests')->onDelete('cascade');
            $table->foreign('imprest_type_setting_id', 'iiri_setting_id_fk')
                ->references('id')->on('imprest_type_settings')->nullOnDelete();
            $table->foreign('sub_project_id', 'iiri_subproj_id_fk')
                ->references('id')->on('sub_projects')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institution_imprest_request_items');

        Schema::table('institution_imprest_requests', function (Blueprint $table) {
            if (Schema::hasColumn('institution_imprest_requests', 'request_type')) {
                $table->dropColumn('request_type');
            }
        });
    }
};

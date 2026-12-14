<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('imprest_type_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('imprest_type_settings', 'object_codes')) {
                $table->json('object_codes')->nullable()->after('object_code');
            }
        });

        // Widen object_code columns to safely store comma-separated summary if multiple codes selected
        DB::statement("ALTER TABLE imprest_type_settings MODIFY COLUMN object_code VARCHAR(191) NULL");
        DB::statement("ALTER TABLE institution_imprest_request_items MODIFY COLUMN object_code VARCHAR(191) NULL");

        // Backfill any existing rows with single object_code into object_codes JSON array
        $rows = DB::table('imprest_type_settings')->whereNotNull('object_code')->get();
        foreach ($rows as $row) {
            if (empty($row->object_codes) && !empty($row->object_code)) {
                $codes = array_values(array_filter(array_map('trim', explode(',', $row->object_code))));
                DB::table('imprest_type_settings')
                    ->where('id', $row->id)
                    ->update(['object_codes' => json_encode($codes)]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('imprest_type_settings', function (Blueprint $table) {
            if (Schema::hasColumn('imprest_type_settings', 'object_codes')) {
                $table->dropColumn('object_codes');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Rename vote_code to head_no
        DB::statement("ALTER TABLE institutions CHANGE vote_code head_no VARCHAR(50) NOT NULL");

        // 2. Rename head_title to hod_designation
        DB::statement("ALTER TABLE institutions CHANGE head_title hod_designation VARCHAR(100) NULL COMMENT 'Designation of Head of Department: e.g. Secretary, Director, Commissioner'");

        // 3. Drop head_name
        Schema::table('institutions', function (Blueprint $table) {
            if (Schema::hasColumn('institutions', 'head_name')) {
                $table->dropColumn('head_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->string('head_name', 191)->nullable()->after('hod_designation');
        });

        DB::statement("ALTER TABLE institutions CHANGE hod_designation head_title VARCHAR(100) NULL");
        DB::statement("ALTER TABLE institutions CHANGE head_no vote_code VARCHAR(50) NOT NULL");
    }
};

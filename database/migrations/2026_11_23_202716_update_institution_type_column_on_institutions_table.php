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
        // Change enum column to varchar(50) to support custom clusters
        DB::statement("ALTER TABLE institutions MODIFY institution_type VARCHAR(50) NOT NULL DEFAULT 'provincial_department'");

        // Map existing data to the 4 approved Northern Provincial Council types:
        // 1. Governor cluster (Heads 400, 401, 402)
        DB::table('institutions')
            ->whereIn('vote_code', ['400', '401', '402'])
            ->orWhere('name', 'like', "%Governor's Secretariat%")
            ->orWhere('name', 'like', "%Public Service Commission%")
            ->orWhere('name', 'like', "%Council Secretariat%")
            ->update(['institution_type' => 'governor_cluster']);

        // 2. CS Cluster (Chief Secretary, Deputy Chief Secretaries - Heads 420, 421, 315, 422, 423, 424)
        DB::table('institutions')
            ->whereIn('vote_code', ['420', '421', '315', '422', '423', '424'])
            ->orWhere('name', 'like', "%Chief Secretary's Secretariat%")
            ->orWhere('name', 'like', "%Deputy Chief Secretary%")
            ->orWhere('name', 'like', "%Provincial Treasury%")
            ->update(['institution_type' => 'cs_cluster']);

        // 3. Provincial Ministry (Heads 410, 411, 412, 413, 414)
        DB::table('institutions')
            ->whereIn('vote_code', ['410', '411', '412', '413', '414'])
            ->orWhere('institution_type', 'ministry')
            ->orWhere('name', 'like', "%Ministry%")
            ->update(['institution_type' => 'provincial_ministry']);

        // 4. Provincial Department (All remaining departments)
        DB::table('institutions')
            ->whereNotIn('institution_type', ['governor_cluster', 'cs_cluster', 'provincial_ministry'])
            ->update(['institution_type' => 'provincial_department']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE institutions MODIFY institution_type ENUM('secretariat','commission','ministry','department','office','council') NOT NULL DEFAULT 'department'");
    }
};

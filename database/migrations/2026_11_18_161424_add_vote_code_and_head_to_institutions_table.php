<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            // Official NPC budget vote/sub-vote number (e.g. 400, 401, 410...)
            $table->string('vote_code', 20)->nullable()->after('code')->comment('Official NPC budget vote/sub-vote number');

            // Parent institution (for sub-departments grouped under a ministry/secretariat)
            $table->unsignedBigInteger('parent_id')->nullable()->after('vote_code');
            $table->foreign('parent_id')->references('id')->on('institutions')->nullOnDelete();

            // Institution type classification
            $table->enum('institution_type', [
                'secretariat',      // Governor's Secretariat, Chief Secretary's
                'commission',       // Public Service Commission, etc.
                'ministry',         // Provincial Ministries
                'department',       // Provincial Departments
                'office',           // Deputy Chief Secretary offices
                'council',          // Provincial / Municipal Councils
            ])->default('department')->after('parent_id');

            // Institution Head details
            $table->string('head_title', 100)->nullable()->after('is_active')
                ->comment('Title of head: e.g. Secretary, Director, Commissioner');
            $table->string('head_name', 191)->nullable()->after('head_title')
                ->comment('Full name of the current institution head');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropColumn(['vote_code', 'parent_id', 'institution_type', 'head_title', 'head_name']);
        });
    }
};

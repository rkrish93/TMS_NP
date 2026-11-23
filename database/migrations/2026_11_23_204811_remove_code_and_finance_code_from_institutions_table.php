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
        // 1. Ensure any null vote_code gets populated from code or finance_code
        DB::statement("UPDATE institutions SET vote_code = COALESCE(NULLIF(vote_code, ''), NULLIF(finance_code, ''), NULLIF(code, ''), CONCAT('HEAD-', id)) WHERE vote_code IS NULL OR vote_code = ''");

        // 2. Modify vote_code to varchar(50) and make it unique
        Schema::table('institutions', function (Blueprint $table) {
            $table->string('vote_code', 50)->nullable(false)->change();
            $table->unique('vote_code');
        });

        // 3. Drop code and finance_code columns
        Schema::table('institutions', function (Blueprint $table) {
            if (Schema::hasColumn('institutions', 'code')) {
                $table->dropUnique('institutions_code_unique');
                $table->dropColumn('code');
            }
            if (Schema::hasColumn('institutions', 'finance_code')) {
                $table->dropColumn('finance_code');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->string('code')->nullable()->after('name');
            $table->string('finance_code', 50)->nullable()->after('vote_code');
        });

        DB::statement("UPDATE institutions SET code = vote_code, finance_code = vote_code");

        Schema::table('institutions', function (Blueprint $table) {
            $table->unique('code');
        });
    }
};

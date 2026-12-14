<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('institutions')) {
            return;
        }

        $treasury = DB::table('institutions')
            ->where('name', 'Northern Provincial Council Treasury')
            ->first()
            ?? DB::table('institutions')->where('head_no', '315')->first()
            ?? DB::table('institutions')->where('name', 'like', '%Treasury%')->first();

        if ($treasury) {
            DB::table('institutions')
                ->where('id', $treasury->id)
                ->update([
                    'name'       => 'Northern Provincial Council Treasury',
                    'is_active'  => true,
                    'updated_at' => now(),
                ]);
            $treasuryId = $treasury->id;
        } else {
            $treasuryId = DB::table('institutions')->insertGetId([
                'name'             => 'Northern Provincial Council Treasury',
                'head_no'          => '315',
                'institution_type' => 'cs_cluster',
                'is_active'        => true,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'user_level')) {
            DB::table('users')
                ->where('user_level', 'npc_treasury')
                ->update([
                    'institution_id' => $treasuryId,
                    'updated_at'     => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Data sync migration — no destructive rollback
    }
};

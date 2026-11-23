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
        Schema::table('users', function (Blueprint $table) {
            $table->string('nic', 20)->nullable()->unique()->after('name');
            $table->string('mobile_number', 30)->nullable()->unique()->after('email');
            $table->string('designation', 100)->nullable()->after('mobile_number');
            $table->string('user_level', 50)->default('npc_treasury')->after('institution_id')
                ->comment('npc_treasury or provincial_institution');
            $table->boolean('is_active')->default(true)->after('user_level');
        });

        // Seed initial NIC and mobile numbers for existing demo users to maintain uniqueness
        $existingUsers = DB::table('users')->get();
        foreach ($existingUsers as $idx => $user) {
            $nic = '198' . ($idx + 1) . str_pad($user->id * 1111111, 8, '0', STR_PAD_LEFT);
            $mobile = '+94 77 ' . str_pad($user->id * 222333, 7, '0', STR_PAD_LEFT);
            $userLevel = ($user->institution_id && $user->institution_id > 2) ? 'provincial_institution' : 'npc_treasury';

            DB::table('users')->where('id', $user->id)->update([
                'nic'           => $nic,
                'mobile_number' => $mobile,
                'user_level'    => $userLevel,
                'is_active'     => true,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nic', 'mobile_number', 'designation', 'user_level', 'is_active']);
        });
    }
};

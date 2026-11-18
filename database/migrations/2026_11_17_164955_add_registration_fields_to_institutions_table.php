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
            $table->string('finance_code', 50)->nullable()->after('code');
            $table->string('email', 191)->nullable()->after('address');
            $table->string('phone_number', 50)->nullable()->after('email');
            $table->string('bank_name', 191)->nullable()->after('phone_number');
            $table->string('bank_account_name', 191)->nullable()->after('bank_name');
            $table->string('account_number', 100)->nullable()->after('bank_account_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->dropColumn([
                'finance_code',
                'email',
                'phone_number',
                'bank_name',
                'bank_account_name',
                'account_number',
            ]);
        });
    }
};

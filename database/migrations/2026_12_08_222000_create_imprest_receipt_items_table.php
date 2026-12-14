<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('imprest_receipt_items')) {
            Schema::create('imprest_receipt_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('imprest_receipt_id')
                    ->constrained('imprest_receipts')
                    ->onDelete('cascade');
                $table->foreignId('imprest_type_id')
                    ->nullable()
                    ->constrained('tod_imprest_types')
                    ->nullOnDelete();
                $table->foreignId('imprest_sub_type_id')
                    ->nullable()
                    ->constrained('tod_imprest_types')
                    ->nullOnDelete();
                $table->decimal('amount', 15, 2);
                $table->string('remarks', 500)->nullable();
                $table->timestamps();
            });
        }

        // Backfill existing imprest_receipts into imprest_receipt_items
        $receipts = DB::table('imprest_receipts')->get();
        foreach ($receipts as $receipt) {
            $hasItems = DB::table('imprest_receipt_items')
                ->where('imprest_receipt_id', $receipt->id)
                ->exists();

            if (!$hasItems && (float) $receipt->received_amount > 0) {
                DB::table('imprest_receipt_items')->insert([
                    'imprest_receipt_id'  => $receipt->id,
                    'imprest_type_id'     => $receipt->imprest_type_id,
                    'imprest_sub_type_id' => $receipt->imprest_sub_type_id,
                    'amount'              => $receipt->received_amount,
                    'remarks'             => null,
                    'created_at'          => $receipt->created_at ?? now(),
                    'updated_at'          => $receipt->updated_at ?? now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('imprest_receipt_items');
    }
};

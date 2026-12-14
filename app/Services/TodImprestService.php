<?php

namespace App\Services;

use App\Models\FinancialYear;
use App\Models\ImprestReceipt;
use App\Models\ImprestReceiptItem;
use App\Models\TodImprestType;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TodImprestService
{
    /**
     * Record a direct Imprest Received from TOD with one or more type/amount lines.
     */
    public function recordDirectReceipt(array $data, User $user): ImprestReceipt
    {
        return DB::transaction(function () use ($data, $user) {
            $receivedDate = Carbon::parse($data['received_at']);
            $fyId = $data['financial_year_id'] ?? null;

            if (!$fyId) {
                $fy = FinancialYear::where('year', $receivedDate->year)->first()
                    ?? FinancialYear::where('is_active', true)->first()
                    ?? FinancialYear::first();
                $fyId = $fy?->id;
            }

            $items = array_values($data['items']);
            $totalAmount = round(array_reduce($items, fn($carry, $item) => $carry + (float) $item['amount'], 0.0), 2);
            $primaryItem = $items[0] ?? null;

            $receipt = ImprestReceipt::create([
                'financial_year_id'   => $fyId,
                'imprest_request_id'  => null,
                'reference_no'        => trim($data['reference_no']),
                'receipt_number'      => trim($data['receipt_number']),
                'received_at'         => $receivedDate->toDateString(),
                'received_amount'     => $totalAmount,
                'imprest_type_id'     => $primaryItem['imprest_type_id'] ?? null,
                'imprest_sub_type_id' => $primaryItem['imprest_sub_type_id'] ?? null,
                'received_by_user_id' => $user->id,
                'remarks'             => $data['remarks'] ?? null,
            ]);

            foreach ($items as $item) {
                $receipt->items()->create([
                    'imprest_type_id'     => $item['imprest_type_id'],
                    'imprest_sub_type_id' => !empty($item['imprest_sub_type_id']) ? $item['imprest_sub_type_id'] : null,
                    'amount'              => round((float) $item['amount'], 2),
                    'remarks'             => $item['remarks'] ?? null,
                ]);
            }

            $receipt->load('items');

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'CREATE_TOD_IMPREST_RECEIPT',
                'table_name'   => 'imprest_receipts',
                'record_id'    => $receipt->id,
                'old_values'   => null,
                'new_values'   => $receipt->toArray(),
                'performed_at' => now(),
            ]);

            return $receipt;
        });
    }

    /**
     * Update an existing Imprest Received from TOD record and its type/amount lines.
     */
    public function updateDirectReceipt(ImprestReceipt $receipt, array $data, User $user): ImprestReceipt
    {
        return DB::transaction(function () use ($receipt, $data, $user) {
            $oldValues = $receipt->load('items')->toArray();
            $receivedDate = Carbon::parse($data['received_at']);
            $fyId = $data['financial_year_id'] ?? $receipt->financial_year_id;

            if (!$fyId) {
                $fy = FinancialYear::where('year', $receivedDate->year)->first()
                    ?? FinancialYear::where('is_active', true)->first();
                $fyId = $fy?->id;
            }

            $items = array_values($data['items']);
            $totalAmount = round(array_reduce($items, fn($carry, $item) => $carry + (float) $item['amount'], 0.0), 2);
            $primaryItem = $items[0] ?? null;

            $receipt->update([
                'financial_year_id'   => $fyId,
                'reference_no'        => trim($data['reference_no']),
                'receipt_number'      => trim($data['receipt_number']),
                'received_at'         => $receivedDate->toDateString(),
                'received_amount'     => $totalAmount,
                'imprest_type_id'     => $primaryItem['imprest_type_id'] ?? null,
                'imprest_sub_type_id' => $primaryItem['imprest_sub_type_id'] ?? null,
                'remarks'             => $data['remarks'] ?? null,
            ]);

            $receipt->items()->delete();
            foreach ($items as $item) {
                $receipt->items()->create([
                    'imprest_type_id'     => $item['imprest_type_id'],
                    'imprest_sub_type_id' => !empty($item['imprest_sub_type_id']) ? $item['imprest_sub_type_id'] : null,
                    'amount'              => round((float) $item['amount'], 2),
                    'remarks'             => $item['remarks'] ?? null,
                ]);
            }

            $updated = $receipt->fresh(['items']);

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'UPDATE_TOD_IMPREST_RECEIPT',
                'table_name'   => 'imprest_receipts',
                'record_id'    => $receipt->id,
                'old_values'   => $oldValues,
                'new_values'   => $updated->toArray(),
                'performed_at' => now(),
            ]);

            return $updated;
        });
    }

    /**
     * Delete an Imprest Received from TOD record.
     */
    public function deleteDirectReceipt(ImprestReceipt $receipt, User $user): void
    {
        DB::transaction(function () use ($receipt, $user) {
            $oldValues = $receipt->load('items')->toArray();
            $id = $receipt->id;
            $receipt->delete();

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'DELETE_TOD_IMPREST_RECEIPT',
                'table_name'   => 'imprest_receipts',
                'record_id'    => $id,
                'old_values'   => $oldValues,
                'new_values'   => null,
                'performed_at' => now(),
            ]);
        });
    }

    /**
     * Get macro summary of Received Imprests from TOD (accurately aggregated across multi-type items).
     */
    public function getTodSummary(?int $financialYearId = null, ?int $imprestTypeId = null): array
    {
        $receiptsQuery = ImprestReceipt::query();
        if ($financialYearId) {
            $receiptsQuery->where('financial_year_id', $financialYearId);
        }
        if ($imprestTypeId) {
            $receiptsQuery->where(function ($q) use ($imprestTypeId) {
                $q->where('imprest_type_id', $imprestTypeId)
                  ->orWhereHas('items', fn($iq) => $iq->where('imprest_type_id', $imprestTypeId));
            });
        }

        $totalReceipts = (clone $receiptsQuery)->count();

        // Sum item amounts for exact breakdown across multi-type receipts
        $itemsQuery = ImprestReceiptItem::whereHas('imprestReceipt', function ($q) use ($financialYearId) {
            if ($financialYearId) {
                $q->where('financial_year_id', $financialYearId);
            }
        });

        if ($imprestTypeId) {
            $itemsQuery->where('imprest_type_id', $imprestTypeId);
        }

        // Check if receipts have items; fall back gracefully if any legacy receipt lacks items
        $hasItems = (clone $itemsQuery)->exists();
        if ($hasItems) {
            $totalReceived = (float) (clone $itemsQuery)->sum('amount');

            $recurrentReceived = (float) (clone $itemsQuery)->whereHas('imprestType', function ($q) {
                $q->where('category', TodImprestType::CATEGORY_RECURRENT);
            })->sum('amount');

            $capitalReceived = (float) (clone $itemsQuery)->whereHas('imprestType', function ($q) {
                $q->whereIn('category', [
                    TodImprestType::CATEGORY_CAPITAL,
                    TodImprestType::CATEGORY_LINE_MINISTRY_CAPITAL,
                ]);
            })->sum('amount');

            $currentMonthItems = (clone $itemsQuery)->whereHas('imprestReceipt', function ($q) {
                $q->whereYear('received_at', now()->year)
                  ->whereMonth('received_at', now()->month);
            });
            $currentMonthReceived = (float) $currentMonthItems->sum('amount');
        } else {
            $totalReceived = (float) (clone $receiptsQuery)->sum('received_amount');

            $recurrentReceived = (float) (clone $receiptsQuery)->whereHas('imprestType', function ($q) {
                $q->where('category', TodImprestType::CATEGORY_RECURRENT);
            })->sum('received_amount');

            $capitalReceived = (float) (clone $receiptsQuery)->whereHas('imprestType', function ($q) {
                $q->whereIn('category', [
                    TodImprestType::CATEGORY_CAPITAL,
                    TodImprestType::CATEGORY_LINE_MINISTRY_CAPITAL,
                ]);
            })->sum('received_amount');

            $currentMonthReceived = (float) (clone $receiptsQuery)
                ->whereYear('received_at', now()->year)
                ->whereMonth('received_at', now()->month)
                ->sum('received_amount');
        }

        $currentMonthCount = (clone $receiptsQuery)
            ->whereYear('received_at', now()->year)
            ->whereMonth('received_at', now()->month)
            ->count();

        return [
            'total_received'         => $totalReceived,
            'total_receipts'         => $totalReceipts,
            'recurrent_received'     => $recurrentReceived,
            'capital_received'       => $capitalReceived,
            'current_month_received' => $currentMonthReceived,
            'current_month_count'    => $currentMonthCount,
        ];
    }
}

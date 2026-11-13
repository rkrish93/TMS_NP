<?php

namespace App\Services;

use App\Models\BudgetAllocation;
use App\Models\AllocationRevision;
use App\Models\FinancialBalance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class BudgetAllocationService
{
    /**
     * Create a new budget allocation in draft status.
     *
     * @param array $data
     * @return BudgetAllocation
     */
    public function create(array $data): BudgetAllocation
    {
        return DB::transaction(function () use ($data) {
            // Ensure reference number is unique – validation already done.
            $allocation = BudgetAllocation::create($data);
            // Initialize related financial balance if needed.
            return $allocation;
        });
    }

    /**
     * Update a draft budget allocation.
     */
    public function update(BudgetAllocation $allocation, array $data): void
    {
        DB::transaction(function () use ($allocation, $data) {
            $allocation->update($data);
        });
    }

    /**
     * Change status (e.g., draft → submitted).
     */
    public function changeStatus(BudgetAllocation $allocation, string $status): void
    {
        DB::transaction(function () use ($allocation, $status) {
            $allocation->update(['status' => $status]);
        });
    }

    /**
     * Approve a budget allocation.
     * Records approval and updates financial balances.
     */
    public function approve(BudgetAllocation $allocation, int $userId): void
    {
        DB::transaction(function () use ($allocation, $userId) {
            // Guard against already approved
            if ($allocation->status === 'approved') {
                return;
            }
            $allocation->update([
                'status' => 'approved',
                'approved_by_user_id' => $userId,
                'approved_at' => now(),
            ]);
            // Post to balance
            $balanceService = app(FinancialBalanceService::class);
            $balanceService->postBudgetAllocation($allocation);
        });
    }

    /**
     * Reject a budget allocation.
     */
    public function reject(BudgetAllocation $allocation, int $userId): void
    {
        DB::transaction(function () use ($allocation, $userId) {
            $allocation->update([
                'status' => 'rejected',
                'rejected_by_user_id' => $userId,
                'rejected_at' => now(),
            ]);
        });
    }
}
?>

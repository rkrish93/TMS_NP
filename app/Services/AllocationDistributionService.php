<?php

namespace App\Services;

use App\Models\AllocationDistribution;
use App\Models\BudgetAllocation;
use App\Models\SupplementaryAllocation;
use App\Models\FinancialBalance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AllocationDistributionService
{
    /**
     * Create a new allocation distribution (draft).
     *
     * @param array $data
     * @return AllocationDistribution
     */
    public function create(array $data): AllocationDistribution
    {
        return DB::transaction(function () use ($data) {
            // Determine source allocation model
            $source = $this->resolveSource($data['source_allocation_id']);
            // Lock source row for update to prevent race conditions
            $source = $source->lockForUpdate()->first();

            // Ensure sufficient available balance
            $balanceService = app(FinancialBalanceService::class);
            $available = $balanceService->availableForDistribution(
                $source,
                $data['financial_year_id'],
                $data['vote_id'],
                $data['financial_head_id']
            );
            if ($data['amount'] > $available) {
                throw new \InvalidArgumentException('Insufficient available balance for distribution.');
            }

            // Create distribution record
            $distribution = AllocationDistribution::create($data);
            // Note: posting to balance occurs on approval, not on draft creation
            return $distribution;
        });
    }

    /**
     * Update a draft distribution.
     */
    public function update(AllocationDistribution $distribution, array $data): void
    {
        DB::transaction(function () use ($distribution, $data) {
            // Only draft or submitted distributions can be updated
            if (in_array($distribution->status, ['approved', 'rejected', 'cancelled'])) {
                throw new \InvalidArgumentException('Cannot update a distribution in its current status.');
            }
            $distribution->update($data);
        });
    }

    /**
     * Change status (e.g., draft → submitted).
     */
    public function changeStatus(AllocationDistribution $distribution, string $status): void
    {
        DB::transaction(function () use ($distribution, $status) {
            $distribution->update(['status' => $status]);
        });
    }

    /**
     * Approve a distribution and update balances.
     */
    public function approve(AllocationDistribution $distribution, int $userId): void
    {
        DB::transaction(function () use ($distribution, $userId) {
            if ($distribution->status === 'approved') {
                return;
            }
            // Re‑check available balance before posting
            $source = $this->resolveSource($distribution->source_allocation_id);
            $source = $source->lockForUpdate()->first();
            $balanceService = app(FinancialBalanceService::class);
            $available = $balanceService->availableForDistribution(
                $source,
                $distribution->financial_year_id,
                $distribution->vote_id,
                $distribution->financial_head_id
            );
            if ($distribution->amount > $available) {
                throw new \InvalidArgumentException('Insufficient available balance at approval time.');
            }

            $distribution->update([
                'status' => 'approved',
                'approved_by_user_id' => $userId,
                'approved_at' => now(),
            ]);

            // Post the amount to the institution's balance
            $balanceService->postDistribution($distribution);
        });
    }

    /**
     * Reject a distribution.
     */
    public function reject(AllocationDistribution $distribution, int $userId): void
    {
        DB::transaction(function () use ($distribution, $userId) {
            $distribution->update([
                'status' => 'rejected',
                'rejected_by_user_id' => $userId,
                'rejected_at' => now(),
            ]);
        });
    }

    /**
     * Resolve the source allocation model (budget or supplementary) based on the id.
     *
     * @param int $id
     * @return \Illuminate\Database\Eloquent\Builder
     */
    protected function resolveSource(int $id)
    {
        // Try budget allocation first, then supplementary
        $budget = BudgetAllocation::where('id', $id);
        if ($budget->exists()) {
            return $budget;
        }
        return SupplementaryAllocation::where('id', $id);
    }
}
?>

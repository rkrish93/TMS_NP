<?php

namespace App\Services;

use App\Models\BudgetAllocation;
use App\Models\SupplementaryAllocation;
use App\Models\AllocationRevision;
use App\Models\AllocationDistribution;
use App\Models\Institution;
use App\Models\Ministry;
use App\Models\FinancialYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FinancialBalanceService
{
    /**
     * Calculate Total Approved Annual Budget Allocation.
     */
    public function totalBudgetAllocation(array $filters = []): float
    {
        $query = BudgetAllocation::where('status', 'approved');
        $query = $this->applyStandardFilters($query, $filters);
        $query = $this->applyInstitutionVoteFilter($query, $filters);
        return (float) $query->sum('amount');
    }

    /**
     * Calculate Total Approved Recurrent Budget Allocation.
     */
    public function totalRecurrentAllocation(array $filters = []): float
    {
        $query = BudgetAllocation::where('status', 'approved')
            ->where('grant_type', 'recurrent');
        $query = $this->applyStandardFilters($query, $filters);
        $query = $this->applyInstitutionVoteFilter($query, $filters);
        return (float) $query->sum('amount');
    }

    /**
     * Calculate Total Approved Capital Budget Allocation.
     */
    public function totalCapitalAllocation(array $filters = []): float
    {
        $query = BudgetAllocation::where('status', 'approved')
            ->where('grant_type', 'capital');
        $query = $this->applyStandardFilters($query, $filters);
        $query = $this->applyInstitutionVoteFilter($query, $filters);
        return (float) $query->sum('amount');
    }

    /**
     * Calculate Total Approved Supplementary Allocation.
     */
    public function totalSupplementaryAllocation(array $filters = []): float
    {
        $query = SupplementaryAllocation::where('status', 'approved');
        $query = $this->applyStandardFilters($query, $filters);
        $query = $this->applyInstitutionVoteFilter($query, $filters);

        if (!empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }
        if (!empty($filters['ministry_id'])) {
            $query->where('ministry_id', $filters['ministry_id']);
        }

        return (float) $query->sum('amount');
    }

    /**
     * Calculate Net Revisions for approved budget allocations.
     * Revisions change the allocation amount. Difference = (revised_amount - original budget amount)
     * Or sum of revisions. If revised_amount replaces amount, net revision is difference.
     */
    public function totalNetRevisions(array $filters = []): float
    {
        $query = AllocationRevision::query();

        if (!empty($filters['financial_year_id']) || !empty($filters['vote_id']) || !empty($filters['financial_head_id'])) {
            $query->whereHas('budgetAllocation', function ($q) use ($filters) {
                if (!empty($filters['financial_year_id'])) {
                    $q->where('financial_year_id', $filters['financial_year_id']);
                }
                if (!empty($filters['vote_id'])) {
                    $q->where('vote_id', $filters['vote_id']);
                }
                if (!empty($filters['financial_head_id'])) {
                    $q->where('financial_head_id', $filters['financial_head_id']);
                }
            });
        }

        // Calculate the difference between revised_amount and the original budget allocation amount
        $revisions = $query->with('budgetAllocation')->get();
        $net = 0.0;
        foreach ($revisions as $rev) {
            if ($rev->budgetAllocation && $rev->budgetAllocation->status === 'approved') {
                $net += ((float) $rev->revised_amount - (float) $rev->budgetAllocation->amount);
            }
        }

        return $net;
    }

    /**
     * Total Revised Budget Allocation = (Approved Budget + Net Revisions).
     */
    public function totalRevisedBudgetAllocation(array $filters = []): float
    {
        $budget = $this->totalBudgetAllocation($filters);
        $revisions = $this->totalNetRevisions($filters);
        return $budget + $revisions;
    }

    /**
     * Total Approved Allocation Distributed to Institutions.
     */
    public function totalDistributedAllocation(array $filters = []): float
    {
        $query = AllocationDistribution::where('status', 'approved');
        $query = $this->applyStandardFilters($query, $filters);

        if (!empty($filters['institution_id'])) {
            $query->where('institution_id', $filters['institution_id']);
        }

        return (float) $query->sum('amount');
    }

    /**
     * Total Available Allocation = Total Revised Budget + Total Supplementary.
     */
    public function totalAvailableAllocation(array $filters = []): float
    {
        return $this->totalRevisedBudgetAllocation($filters) + $this->totalSupplementaryAllocation($filters);
    }

    /**
     * Remaining Undistributed Allocation = Total Available - Total Distributed.
     */
    public function remainingUndistributedAllocation(array $filters = []): float
    {
        $available = $this->totalAvailableAllocation($filters);
        $distributed = $this->totalDistributedAllocation($filters);
        return max(0.0, $available - $distributed);
    }

    /**
     * Supplementary breakdown: State Treasury vs Other Ministries.
     */
    public function supplementarySourceBreakdown(array $filters = []): array
    {
        $treasuryFilters = array_merge($filters, ['source' => 'treasury']);
        $ministryFilters = array_merge($filters, ['source' => 'ministry']);

        $treasuryAmount = $this->totalSupplementaryAllocation($treasuryFilters);
        $ministryAmount = $this->totalSupplementaryAllocation($ministryFilters);

        return [
            'treasury' => $treasuryAmount,
            'ministries' => $ministryAmount,
            'total' => $treasuryAmount + $ministryAmount,
        ];
    }

    /**
     * Ministry-wise supplementary allocation summary.
     */
    public function ministryWiseSupplementarySummary(array $filters = []): array
    {
        $query = SupplementaryAllocation::where('status', 'approved')
            ->whereNotNull('ministry_id')
            ->with('ministry');

        $query = $this->applyStandardFilters($query, $filters);

        $results = $query->select('ministry_id', DB::raw('SUM(amount) as total_amount'), DB::raw('COUNT(*) as count'))
            ->groupBy('ministry_id')
            ->get();

        return $results->map(function ($item) {
            return [
                'ministry_id' => $item->ministry_id,
                'ministry_name' => $item->ministry->name ?? 'Unknown Ministry',
                'ministry_code' => $item->ministry->code ?? 'N/A',
                'total_amount' => (float) $item->total_amount,
                'count' => $item->count,
            ];
        })->toArray();
    }

    /**
     * Institution-wise allocation distribution summary for all institutions.
     */
    public function institutionWiseSummary(array $filters = []): array
    {
        $institutions = Institution::orderBy('name')->get();

        $query = AllocationDistribution::where('status', 'approved');
        $query = $this->applyStandardFilters($query, $filters);

        if (!empty($filters['institution_id'])) {
            $query->where('institution_id', $filters['institution_id']);
        }

        $distributionMap = $query->select('institution_id', DB::raw('SUM(amount) as total_distributed'), DB::raw('COUNT(*) as dist_count'))
            ->groupBy('institution_id')
            ->pluck('total_distributed', 'institution_id')
            ->toArray();

        $countMap = $query->groupBy('institution_id')
            ->pluck('dist_count', 'institution_id')
            ->toArray();

        $totalDistributedAll = array_sum($distributionMap);

        $list = [];
        foreach ($institutions as $inst) {
            // If filtering by a single institution, omit others
            if (!empty($filters['institution_id']) && $inst->id != $filters['institution_id']) {
                continue;
            }

            $distributed = (float) ($distributionMap[$inst->id] ?? 0.0);
            $count = (int) ($countMap[$inst->id] ?? 0);
            $sharePercentage = $totalDistributedAll > 0 ? ($distributed / $totalDistributedAll) * 100 : 0.0;

            $list[] = [
                'id' => $inst->id,
                'name' => $inst->name,
                'code' => $inst->code,
                'approved_allocation' => $distributed,
                'distribution_count' => $count,
                'share_percentage' => round($sharePercentage, 2),
            ];
        }

        return [
            'total_institutions' => $institutions->count(),
            'active_institutions_count' => count(array_filter($distributionMap, fn($v) => $v > 0)),
            'total_distributed' => $totalDistributedAll,
            'institutions' => $list,
        ];
    }

    /**
     * Available amount from a source allocation for distribution.
     * Used by AllocationDistributionService.
     */
    public function availableForDistribution($source, int $fyId, int $voteId, int $headId): float
    {
        if (!$source) {
            return 0.0;
        }

        $sourceAmount = (float) $source->amount;

        // Check if there are revisions on this source (if budget allocation)
        if ($source instanceof BudgetAllocation) {
            $latestRev = $source->revisions()->latest('revised_at')->first();
            if ($latestRev) {
                $sourceAmount = (float) $latestRev->revised_amount;
            }
        }

        // Sum of all approved distributions already made from this source
        $alreadyDistributed = (float) AllocationDistribution::where('source_allocation_id', $source->id)
            ->where('source_type', ($source instanceof BudgetAllocation) ? 'budget' : 'supplementary')
            ->where('status', 'approved')
            ->sum('amount');

        return max(0.0, $sourceAmount - $alreadyDistributed);
    }

    /**
     * Post/record balance updates when a budget allocation is approved.
     */
    public function postBudgetAllocation(BudgetAllocation $allocation): void
    {
        // Budget allocation approval is persisted in budget_allocations table
    }

    /**
     * Post/record balance updates when an allocation distribution is approved.
     */
    public function postDistribution(AllocationDistribution $distribution): void
    {
        // Allocation distribution approval is persisted in allocation_distributions table
    }

    /**
     * Helper to apply common filters (Financial Year, Vote, Financial Head).
     */
    protected function applyStandardFilters(Builder $query, array $filters): Builder
    {
        if (!empty($filters['financial_year_id'])) {
            $query->where('financial_year_id', $filters['financial_year_id']);
        }
        if (!empty($filters['vote_id'])) {
            $query->where('vote_id', $filters['vote_id']);
        }
        if (!empty($filters['financial_head_id'])) {
            $query->where('financial_head_id', $filters['financial_head_id']);
        }
        return $query;
    }

    /**
     * Scope allocation query to votes belonging to a specific institution when institution_id filter is provided.
     */
    protected function applyInstitutionVoteFilter(Builder $query, array $filters): Builder
    {
        if (!empty($filters['institution_id'])) {
            $instId = (int) $filters['institution_id'];
            $query->whereHas('vote', function ($vq) use ($instId) {
                $vq->where('institution_id', $instId)
                   ->orWhereHas('institutions', function ($iq) use ($instId) {
                       $iq->where('institutions.id', $instId);
                   });
            });
        }
        return $query;
    }
}


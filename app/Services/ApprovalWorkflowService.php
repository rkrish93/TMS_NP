<?php

namespace App\Services;

use App\Models\BudgetAllocation;
use App\Models\SupplementaryAllocation;
use App\Models\AllocationDistribution;
use App\Models\AllocationRevision;
use App\Models\ApprovalHistory;

class ApprovalWorkflowService
{
    /**
     * Get pending approval summary counts.
     */
    public function getPendingSummary(array $filters = []): array
    {
        $annualQuery = BudgetAllocation::whereIn('status', ['submitted', 'under_review', 'draft']);
        $suppQuery = SupplementaryAllocation::whereIn('status', ['submitted', 'under_review', 'draft']);
        $distQuery = AllocationDistribution::whereIn('status', ['submitted', 'under_review', 'draft']);

        if (!empty($filters['financial_year_id'])) {
            $annualQuery->where('financial_year_id', $filters['financial_year_id']);
            $suppQuery->where('financial_year_id', $filters['financial_year_id']);
            $distQuery->where('financial_year_id', $filters['financial_year_id']);
        }
        if (!empty($filters['vote_id'])) {
            $annualQuery->where('vote_id', $filters['vote_id']);
            $suppQuery->where('vote_id', $filters['vote_id']);
            $distQuery->where('vote_id', $filters['vote_id']);
        }
        if (!empty($filters['financial_head_id'])) {
            $annualQuery->where('financial_head_id', $filters['financial_head_id']);
            $suppQuery->where('financial_head_id', $filters['financial_head_id']);
            $distQuery->where('financial_head_id', $filters['financial_head_id']);
        }
        if (!empty($filters['institution_id'])) {
            $distQuery->where('institution_id', $filters['institution_id']);
        }

        return [
            'pending_annual' => $annualQuery->count(),
            'pending_supplementary' => $suppQuery->count(),
            'pending_distributions' => $distQuery->count(),
            'pending_revisions' => AllocationRevision::whereNull('remarks')->count(),
            'total_pending' => $annualQuery->count() + $suppQuery->count() + $distQuery->count(),
        ];
    }

    /**
     * Get recent approval activities.
     */
    public function getRecentApprovalHistory(int $limit = 6)
    {
        return ApprovalHistory::with('approver')
            ->orderBy('acted_at', 'desc')
            ->limit($limit)
            ->get();
    }
}


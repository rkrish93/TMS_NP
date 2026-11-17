<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\BudgetAllocation;
use App\Models\SupplementaryAllocation;
use App\Models\AllocationDistribution;

class AuditService
{
    /**
     * Get recent activities by transaction type.
     */
    public function getRecentAllocations(int $limit = 5, array $filters = [])
    {
        $query = BudgetAllocation::with(['financialYear', 'vote', 'financialHead', 'createdBy']);
        if (!empty($filters['financial_year_id'])) {
            $query->where('financial_year_id', $filters['financial_year_id']);
        }
        return $query->orderBy('recorded_at', 'desc')->limit($limit)->get();
    }

    public function getRecentSupplementary(int $limit = 5, array $filters = [])
    {
        $query = SupplementaryAllocation::with(['financialYear', 'vote', 'ministry', 'createdBy']);
        if (!empty($filters['financial_year_id'])) {
            $query->where('financial_year_id', $filters['financial_year_id']);
        }
        if (!empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }
        return $query->orderBy('received_at', 'desc')->limit($limit)->get();
    }

    public function getRecentDistributions(int $limit = 5, array $filters = [])
    {
        $query = AllocationDistribution::with(['institution', 'financialYear', 'vote', 'createdBy']);
        if (!empty($filters['financial_year_id'])) {
            $query->where('financial_year_id', $filters['financial_year_id']);
        }
        if (!empty($filters['institution_id'])) {
            $query->where('institution_id', $filters['institution_id']);
        }
        return $query->orderBy('distributed_at', 'desc')->limit($limit)->get();
    }

    public function getRecentLogs(int $limit = 8)
    {
        return AuditLog::with('user')->orderBy('performed_at', 'desc')->limit($limit)->get();
    }
}


<?php

namespace App\Services;

use App\Models\SupplementaryAllocation;
use App\Models\ApprovalHistory;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class SupplementaryAllocationService
{
    /**
     * Create a new supplementary allocation in draft status.
     */
    public function create(array $data): SupplementaryAllocation
    {
        return DB::transaction(function () use ($data) {
            $data['status'] = $data['status'] ?? 'draft';
            $allocation = SupplementaryAllocation::create($data);

            AuditLog::create([
                'user_id' => $data['created_by_user_id'] ?? 1,
                'action' => 'create',
                'table_name' => 'supplementary_allocations',
                'record_id' => $allocation->id,
                'new_values' => $allocation->toArray(),
                'performed_at' => now(),
            ]);

            return $allocation;
        });
    }

    /**
     * Update a draft supplementary allocation.
     */
    public function update(SupplementaryAllocation $allocation, array $data): void
    {
        DB::transaction(function () use ($allocation, $data) {
            $oldValues = $allocation->toArray();
            $allocation->update($data);

            AuditLog::create([
                'user_id' => auth()->id() ?? $allocation->created_by_user_id ?? 1,
                'action' => 'update',
                'table_name' => 'supplementary_allocations',
                'record_id' => $allocation->id,
                'old_values' => $oldValues,
                'new_values' => $allocation->fresh()->toArray(),
                'performed_at' => now(),
            ]);
        });
    }

    /**
     * Change status (draft -> submitted etc.).
     */
    public function changeStatus(SupplementaryAllocation $allocation, string $status): void
    {
        DB::transaction(function () use ($allocation, $status) {
            $allocation->update(['status' => $status]);

            AuditLog::create([
                'user_id' => auth()->id() ?? 1,
                'action' => "status_changed_to_{$status}",
                'table_name' => 'supplementary_allocations',
                'record_id' => $allocation->id,
                'new_values' => ['status' => $status],
                'performed_at' => now(),
            ]);
        });
    }

    /**
     * Approve a supplementary allocation.
     */
    public function approve(SupplementaryAllocation $allocation, int $userId): void
    {
        DB::transaction(function () use ($allocation, $userId) {
            if ($allocation->status === 'approved') {
                return;
            }

            $allocation->update([
                'status' => 'approved',
                'approved_by_user_id' => $userId,
                'approved_at' => now(),
            ]);

            ApprovalHistory::create([
                'transaction_id' => $allocation->id,
                'approver_user_id' => $userId,
                'action' => 'approve',
                'comment' => 'Supplementary allocation approved officially.',
                'acted_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'approve',
                'table_name' => 'supplementary_allocations',
                'record_id' => $allocation->id,
                'new_values' => ['status' => 'approved', 'approved_by_user_id' => $userId, 'approved_at' => now()],
                'performed_at' => now(),
            ]);
        });
    }

    /**
     * Reject a supplementary allocation.
     */
    public function reject(SupplementaryAllocation $allocation, int $userId): void
    {
        DB::transaction(function () use ($allocation, $userId) {
            $allocation->update([
                'status' => 'rejected',
                'approved_by_user_id' => $userId,
                'approved_at' => now(),
            ]);

            ApprovalHistory::create([
                'transaction_id' => $allocation->id,
                'approver_user_id' => $userId,
                'action' => 'reject',
                'comment' => 'Supplementary allocation rejected.',
                'acted_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'reject',
                'table_name' => 'supplementary_allocations',
                'record_id' => $allocation->id,
                'new_values' => ['status' => 'rejected'],
                'performed_at' => now(),
            ]);
        });
    }
}


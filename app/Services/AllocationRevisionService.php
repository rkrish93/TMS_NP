<?php

namespace App\Services;

use App\Models\AllocationRevision;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class AllocationRevisionService
{
    /**
     * Create a new allocation revision.
     */
    public function create(array $data): AllocationRevision
    {
        return DB::transaction(function () use ($data) {
            $data['revised_at'] = $data['revised_at'] ?? now();
            $revision = AllocationRevision::create($data);

            AuditLog::create([
                'user_id' => $data['created_by_user_id'] ?? auth()->id() ?? 1,
                'action' => 'create_revision',
                'table_name' => 'allocation_revisions',
                'record_id' => $revision->id,
                'new_values' => $revision->toArray(),
                'performed_at' => now(),
            ]);

            return $revision;
        });
    }

    /**
     * Update an allocation revision.
     */
    public function update(AllocationRevision $revision, array $data): void
    {
        DB::transaction(function () use ($revision, $data) {
            $oldValues = $revision->toArray();
            $revision->update($data);

            AuditLog::create([
                'user_id' => auth()->id() ?? $revision->created_by_user_id ?? 1,
                'action' => 'update_revision',
                'table_name' => 'allocation_revisions',
                'record_id' => $revision->id,
                'old_values' => $oldValues,
                'new_values' => $revision->fresh()->toArray(),
                'performed_at' => now(),
            ]);
        });
    }
}


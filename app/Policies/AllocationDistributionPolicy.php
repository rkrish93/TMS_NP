<?php

namespace App\Policies;

use App\Models\User;
use App\Models\AllocationDistribution;
use Illuminate\Auth\Access\HandlesAuthorization;

class AllocationDistributionPolicy
{
    use HandlesAuthorization;

    public function before(User $user, $ability)
    {
        if ($user->hasRole('Super Admin') || $user->hasRole('Provincial Treasury Admin')) {
            return true;
        }
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AllocationDistribution $allocationDistribution): bool
    {
        if ($user->hasRole('Institution User') || !empty($user->institution_id)) {
            return (int) $user->institution_id === (int) $allocationDistribution->institution_id;
        }
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('manage-allocation-distributions') || $user->hasAnyRole(['Accountant', 'Budget Officer']);
    }

    public function update(User $user, AllocationDistribution $allocationDistribution): bool
    {
        return ($user->can('manage-allocation-distributions') || $user->hasAnyRole(['Accountant', 'Budget Officer']))
            && $allocationDistribution->status !== 'approved';
    }

    public function delete(User $user, AllocationDistribution $allocationDistribution): bool
    {
        return $this->update($user, $allocationDistribution);
    }

    public function submit(User $user, AllocationDistribution $allocationDistribution): bool
    {
        return ($user->can('manage-allocation-distributions') || $user->hasAnyRole(['Accountant', 'Budget Officer']))
            && in_array($allocationDistribution->status, ['draft', 'rejected']);
    }

    public function approve(User $user, AllocationDistribution $allocationDistribution): bool
    {
        return $user->can('approve-allocation-distributions') || $user->hasRole('Approver');
    }

    public function reject(User $user, AllocationDistribution $allocationDistribution): bool
    {
        return $this->approve($user, $allocationDistribution);
    }
}


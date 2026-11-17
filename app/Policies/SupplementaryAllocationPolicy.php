<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SupplementaryAllocation;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplementaryAllocationPolicy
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
        return $user->can('view-supplementary-allocations') || $user->hasAnyRole(['Accountant', 'Budget Officer', 'Approver']);
    }

    public function view(User $user, SupplementaryAllocation $supplementaryAllocation): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('manage-supplementary-allocations') || $user->hasAnyRole(['Accountant', 'Budget Officer']);
    }

    public function update(User $user, SupplementaryAllocation $supplementaryAllocation): bool
    {
        return ($user->can('manage-supplementary-allocations') || $user->hasAnyRole(['Accountant', 'Budget Officer']))
            && $supplementaryAllocation->status !== 'approved';
    }

    public function delete(User $user, SupplementaryAllocation $supplementaryAllocation): bool
    {
        return $this->update($user, $supplementaryAllocation);
    }

    public function submit(User $user, SupplementaryAllocation $supplementaryAllocation): bool
    {
        return ($user->can('manage-supplementary-allocations') || $user->hasAnyRole(['Accountant', 'Budget Officer']))
            && in_array($supplementaryAllocation->status, ['draft', 'rejected']);
    }

    public function approve(User $user, SupplementaryAllocation $supplementaryAllocation): bool
    {
        return $user->can('approve-supplementary-allocations') || $user->hasRole('Approver');
    }

    public function reject(User $user, SupplementaryAllocation $supplementaryAllocation): bool
    {
        return $this->approve($user, $supplementaryAllocation);
    }
}


<?php

namespace App\Policies;

use App\Models\User;
use App\Models\BudgetAllocation;
use Illuminate\Auth\Access\HandlesAuthorization;

class BudgetAllocationPolicy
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
        return $user->can('view-budget-allocations') || $user->hasAnyRole(['Accountant', 'Budget Officer', 'Approver']);
    }

    public function view(User $user, BudgetAllocation $budgetAllocation): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('manage-budget-allocations') || $user->hasAnyRole(['Accountant', 'Budget Officer']);
    }

    public function update(User $user, BudgetAllocation $budgetAllocation): bool
    {
        return ($user->can('manage-budget-allocations') || $user->hasAnyRole(['Accountant', 'Budget Officer']))
            && $budgetAllocation->status !== 'approved';
    }

    public function delete(User $user, BudgetAllocation $budgetAllocation): bool
    {
        return $this->update($user, $budgetAllocation);
    }

    public function submit(User $user, BudgetAllocation $budgetAllocation): bool
    {
        return ($user->can('manage-budget-allocations') || $user->hasAnyRole(['Accountant', 'Budget Officer']))
            && in_array($budgetAllocation->status, ['draft', 'rejected']);
    }

    public function approve(User $user, BudgetAllocation $budgetAllocation): bool
    {
        return $user->can('approve-budget-allocations') || $user->hasRole('Approver');
    }

    public function reject(User $user, BudgetAllocation $budgetAllocation): bool
    {
        return $this->approve($user, $budgetAllocation);
    }
}


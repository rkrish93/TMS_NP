<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    public function before(User $actor, string $ability)
    {
        if ($actor->isSuperAdmin()) {
            if ($ability === 'delete') {
                return null; // continue to delete method to check self-delete
            }
            return true;
        }
    }

    /**
     * Determine whether the user can view the user directory.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->can('view-users')
            || $actor->isTreasuryAdmin();
    }

    /**
     * Determine whether the user can view the specific user profile.
     */
    public function view(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return true;
        }

        if ($actor->isCentralTreasury()) {
            return true;
        }

        if ($actor->isRestrictedToInstitution() && $actor->can('view-users')) {
            return (int) $actor->institution_id === (int) $target->institution_id;
        }

        return false;
    }

    /**
     * Determine whether the user can create new users.
     */
    public function create(User $actor): bool
    {
        return $actor->can('create-users')
            || $actor->isTreasuryAdmin();
    }

    /**
     * Determine whether the user can update the user.
     */
    public function update(User $actor, User $target): bool
    {
        // Target is Super Admin -> only Super Admin can edit
        if ($target->isSuperAdmin() && !$actor->isSuperAdmin()) {
            return false;
        }

        // Central Treasury Admin can edit
        if ($actor->isTreasuryAdmin()) {
            return true;
        }

        // Self editing basic profile
        if ($actor->id === $target->id) {
            return true;
        }

        // Institution users can ONLY edit other users in their institution if explicitly granted edit-users permission
        if ($actor->isRestrictedToInstitution() && $actor->can('edit-users')) {
            return (int) $actor->institution_id === (int) $target->institution_id
                && ($target->role_rank <= $actor->role_rank);
        }

        return false;
    }

    /**
     * Determine whether the user can delete the user.
     */
    public function delete(User $actor, User $target): bool
    {
        // Cannot delete self
        if ($actor->id === $target->id) {
            return false;
        }

        // Target is Super Admin -> cannot delete
        if ($target->isSuperAdmin()) {
            return false;
        }

        if ($actor->isSuperAdmin()) {
            return true;
        }

        if ($actor->isTreasuryAdmin()) {
            return $target->role_rank < $actor->role_rank;
        }

        // Institution users can ONLY delete lower-rank users in their institution if explicitly granted delete-users permission
        if ($actor->isRestrictedToInstitution() && $actor->can('delete-users')) {
            return (int) $actor->institution_id === (int) $target->institution_id
                && ($target->role_rank < $actor->role_rank);
        }

        return false;
    }

    /**
     * Determine whether the user can toggle activation status.
     */
    public function toggleStatus(User $actor, User $target): bool
    {
        // Cannot deactivate self
        if ($actor->id === $target->id) {
            return false;
        }

        return $this->update($actor, $target);
    }

    /**
     * Determine whether the user can reset password.
     */
    public function resetPassword(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }
}

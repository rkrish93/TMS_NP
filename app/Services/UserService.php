<?php

namespace App\Services;

use App\Models\User;
use App\Models\Institution;
use App\Models\AuditLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * Retrieve a filtered and paginated list of users with strict institution scoping.
     */
    public function listUsers(array $filters, ?User $actor, int $perPage = 15): LengthAwarePaginator
    {
        $query = User::with(['institution', 'roles']);

        // Requirement 7: Apply strict institution-level data access restrictions.
        // A user from one institution must never view another institution's records.
        if ($actor && $actor->isRestrictedToInstitution()) {
            $query->where('institution_id', $actor->institution_id);
        } elseif (!empty($filters['institution_id'])) {
            $query->where('institution_id', $filters['institution_id']);
        }

        // Search by keyword
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nic', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('mobile_number', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        // Filter by user level
        if (!empty($filters['user_level'])) {
            $query->where('user_level', $filters['user_level']);
        }

        // Filter by role
        if (!empty($filters['role'])) {
            $role = $filters['role'];
            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('name', $role);
            });
        }

        // Filter by status
        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('is_active', (bool) $filters['status']);
        }

        return $query->orderBy('is_active', 'desc')
                     ->orderBy('name', 'asc')
                     ->paginate($perPage)
                     ->withQueryString();
    }

    /**
     * Create a new system user within a database transaction and log audit activity.
     */
    public function createUser(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor) {
            $userLevel = $data['user_level'] ?? 'npc_treasury';
            if ($actor->isRestrictedToInstitution()) {
                $userLevel = 'provincial_institution';
                $institutionId = $actor->institution_id;
            } else {
                $institutionId = $userLevel === 'npc_treasury'
                    ? self::resolveTreasuryInstitutionId()
                    : ($data['institution_id'] ?? null);
            }

            $user = User::create([
                'name'           => trim($data['name']),
                'nic'            => strtoupper(trim($data['nic'])),
                'email'          => strtolower(trim($data['email'])),
                'mobile_number'  => trim($data['mobile_number']),
                'designation'    => isset($data['designation']) ? trim($data['designation']) : null,
                'user_level'     => $userLevel,
                'institution_id' => $institutionId,
                'is_active'      => isset($data['is_active']) ? (bool) $data['is_active'] : true,
                'password'       => Hash::make($data['password']),
            ]);

            // Assign role
            if (!empty($data['role'])) {
                $user->syncRoles([$data['role']]);
            }

            // Audit Log (Requirement 10)
            AuditLog::create([
                'user_id'      => $actor->id,
                'action'       => 'CREATE_USER',
                'table_name'   => 'users',
                'record_id'    => $user->id,
                'old_values'   => null,
                'new_values'   => array_merge($user->toArray(), ['assigned_role' => $data['role'] ?? 'None']),
                'performed_at' => now(),
            ]);

            return $user;
        });
    }

    /**
     * Update an existing user within a database transaction and log audit activity.
     */
    public function updateUser(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor) {
            $oldValues = array_merge($user->toArray(), [
                'role' => $user->roles->first()?->name ?? 'None',
            ]);

            $userLevel = $data['user_level'] ?? $user->user_level;
            if ($actor->isRestrictedToInstitution()) {
                if ((int)$user->institution_id !== (int)$actor->institution_id) {
                    abort(403, 'A user from one institution must never edit another institution\'s records.');
                }
                $userLevel = 'provincial_institution';
                $institutionId = $actor->institution_id;
            } else {
                $institutionId = $userLevel === 'npc_treasury'
                    ? self::resolveTreasuryInstitutionId()
                    : ($data['institution_id'] ?? $user->institution_id);
            }

            $updateData = [
                'name'           => trim($data['name']),
                'nic'            => strtoupper(trim($data['nic'])),
                'email'          => strtolower(trim($data['email'])),
                'mobile_number'  => trim($data['mobile_number']),
                'designation'    => isset($data['designation']) ? trim($data['designation']) : $user->designation,
                'user_level'     => $userLevel,
                'institution_id' => $institutionId,
                'is_active'      => isset($data['is_active']) ? (bool) $data['is_active'] : $user->is_active,
            ];

            if (!empty($data['password'])) {
                $updateData['password'] = Hash::make($data['password']);
            }

            $user->update($updateData);

            // Role assignment change detection
            $oldRole = $user->roles->first()?->name;
            $newRole = $data['role'] ?? $oldRole;
            if ($newRole && $newRole !== $oldRole) {
                $user->syncRoles([$newRole]);

                AuditLog::create([
                    'user_id'      => $actor->id,
                    'action'       => 'USER_ROLE_CHANGED',
                    'table_name'   => 'users',
                    'record_id'    => $user->id,
                    'old_values'   => ['role' => $oldRole],
                    'new_values'   => ['role' => $newRole],
                    'performed_at' => now(),
                ]);
            }

            // General update audit log
            AuditLog::create([
                'user_id'      => $actor->id,
                'action'       => 'UPDATE_USER',
                'table_name'   => 'users',
                'record_id'    => $user->id,
                'old_values'   => $oldValues,
                'new_values'   => array_merge($user->fresh()->toArray(), ['role' => $newRole]),
                'performed_at' => now(),
            ]);

            return $user;
        });
    }

    /**
     * Toggle a user's active/inactive status and audit log the action.
     */
    public function toggleStatus(User $user, User $actor): bool
    {
        if ($actor->isRestrictedToInstitution() && (int)$user->institution_id !== (int)$actor->institution_id) {
            abort(403, 'A user from one institution must never modify another institution\'s records.');
        }

        return DB::transaction(function () use ($user, $actor) {
            $newStatus = !$user->is_active;
            $user->update(['is_active' => $newStatus]);

            AuditLog::create([
                'user_id'      => $actor->id,
                'action'       => $newStatus ? 'USER_ACTIVATED' : 'USER_DEACTIVATED',
                'table_name'   => 'users',
                'record_id'    => $user->id,
                'old_values'   => ['is_active' => !$newStatus],
                'new_values'   => ['is_active' => $newStatus],
                'performed_at' => now(),
            ]);

            return $newStatus;
        });
    }

    /**
     * Reset a user's password and audit log the administrative action.
     */
    public function resetPassword(User $user, string $newPassword, User $actor): void
    {
        if ($actor->isRestrictedToInstitution() && (int)$user->institution_id !== (int)$actor->institution_id) {
            abort(403, 'A user from one institution must never modify another institution\'s records.');
        }

        DB::transaction(function () use ($user, $newPassword, $actor) {
            $user->update([
                'password' => Hash::make($newPassword),
            ]);

            AuditLog::create([
                'user_id'      => $actor->id,
                'action'       => 'USER_PASSWORD_RESET',
                'table_name'   => 'users',
                'record_id'    => $user->id,
                'old_values'   => null,
                'new_values'   => ['password_reset_by' => $actor->name, 'reset_at' => now()],
                'performed_at' => now(),
            ]);
        });
    }

    /**
     * Delete or deactivate user based on financial transaction history (Requirement 12).
     */
    public function deleteUser(User $user, User $actor): array
    {
        if ($actor->isRestrictedToInstitution() && (int)$user->institution_id !== (int)$actor->institution_id) {
            abort(403, 'A user from one institution must never delete another institution\'s records.');
        }

        return DB::transaction(function () use ($user, $actor) {
            if ($user->hasFinancialHistory()) {
                // Cannot delete user who has financial transaction history -> Deactivate instead
                $user->update(['is_active' => false]);

                AuditLog::create([
                    'user_id'      => $actor->id,
                    'action'       => 'USER_DEACTIVATED_FINANCIAL_HISTORY',
                    'table_name'   => 'users',
                    'record_id'    => $user->id,
                    'old_values'   => ['is_active' => true],
                    'new_values'   => [
                        'is_active' => false,
                        'reason'    => 'Account deactivated instead of deleted due to historical financial audit trail integrity.',
                    ],
                    'performed_at' => now(),
                ]);

                return [
                    'status'  => 'deactivated',
                    'message' => "User '{$user->name}' has official financial history and cannot be deleted. The account has been deactivated instead.",
                ];
            }

            // User has no financial records -> Safe to hard delete
            $deletedData = $user->toArray();
            $user->syncRoles([]);
            $user->delete();

            AuditLog::create([
                'user_id'      => $actor->id,
                'action'       => 'DELETE_USER',
                'table_name'   => 'users',
                'record_id'    => $deletedData['id'],
                'old_values'   => $deletedData,
                'new_values'   => null,
                'performed_at' => now(),
            ]);

            return [
                'status'  => 'deleted',
                'message' => "User '{$deletedData['name']}' has been permanently deleted.",
            ];
        });
    }

    /**
     * Resolves (or ensures) the official Northern Provincial Council Treasury institution record.
     */
    public static function resolveTreasuryInstitution(): Institution
    {
        $treasury = Institution::where('name', 'Northern Provincial Council Treasury')->first()
            ?? Institution::where('head_no', '315')->first()
            ?? Institution::where('name', 'like', '%Treasury%')->first();

        if (!$treasury) {
            $treasury = Institution::create([
                'name'             => 'Northern Provincial Council Treasury',
                'head_no'          => '315',
                'institution_type' => 'cs_cluster',
                'is_active'        => true,
            ]);
        }

        return $treasury;
    }

    /**
     * Resolves the primary NPC Treasury institution ID.
     */
    public static function resolveTreasuryInstitutionId(): ?int
    {
        return self::resolveTreasuryInstitution()->id;
    }
}

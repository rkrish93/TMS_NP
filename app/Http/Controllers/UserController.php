<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Models\Institution;
use App\Models\AuditLog;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->middleware('auth');
        $this->userService = $userService;
    }

    /**
     * Display a listing of registered users with search and filter capabilities.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        /** @var User $actor */
        $actor = Auth::user();

        $filters = [
            'search'         => $request->input('search'),
            'user_level'     => $request->input('user_level'),
            'role'           => $request->input('role'),
            'institution_id' => $request->input('institution_id'),
            'status'         => $request->input('status'),
        ];

        $users = $this->userService->listUsers($filters, $actor, 15);

        // Summary metrics
        $metricsQuery = User::query();
        if ($actor->isRestrictedToInstitution()) {
            $metricsQuery->where('institution_id', $actor->institution_id);
        }

        $totalUsers        = (clone $metricsQuery)->count();
        $activeUsers       = (clone $metricsQuery)->where('is_active', true)->count();
        $treasuryUsers     = (clone $metricsQuery)->where('user_level', 'npc_treasury')->count();
        $institutionUsers  = (clone $metricsQuery)->where('user_level', 'provincial_institution')->count();

        $availableRoles = User::assignableRolesFor($actor);
        if (empty($availableRoles)) {
            $availableRoles = User::standardRoles();
        }

        // Institutions list - strictly scoped for non-treasury users
        if ($actor->isRestrictedToInstitution()) {
            $institutions = Institution::where('id', $actor->institution_id)->get();
        } else {
            $institutions = Institution::orderByRaw("CAST(REGEXP_REPLACE(IFNULL(head_no,'999'), '[^0-9]', '') AS UNSIGNED) ASC, head_no ASC, name ASC")->get();
        }

        $userLevels = User::userLevels();

        return view('users.index', compact(
            'users',
            'totalUsers',
            'activeUsers',
            'treasuryUsers',
            'institutionUsers',
            'availableRoles',
            'institutions',
            'userLevels'
        ));
    }

    /**
     * Show the user registration form.
     */
    public function create()
    {
        $this->authorize('create', User::class);

        /** @var User $actor */
        $actor = Auth::user();

        $userLevels = User::userLevels();
        $assignableRoles = User::assignableRolesFor($actor);

        // Institutions list - strictly scoped to user's assigned institution for non-treasury users
        if ($actor->isRestrictedToInstitution()) {
            $institutions = Institution::where('id', $actor->institution_id)->get();
            $defaultLevel = 'provincial_institution';
        } else {
            $institutions = Institution::orderByRaw("CAST(REGEXP_REPLACE(IFNULL(head_no,'999'), '[^0-9]', '') AS UNSIGNED) ASC, head_no ASC, name ASC")->get();
            $defaultLevel = 'npc_treasury';
        }

        $treasuryRoles = User::rolesForUserLevel('npc_treasury');
        $institutionRoles = User::rolesForUserLevel('provincial_institution');
        $designations = User::designations();
        $treasuryInstitution = UserService::resolveTreasuryInstitution();

        return view('users.create', compact('userLevels', 'assignableRoles', 'institutions', 'defaultLevel', 'treasuryRoles', 'institutionRoles', 'designations', 'treasuryInstitution'));
    }

    /**
     * Store a newly registered user.
     */
    public function store(StoreUserRequest $request)
    {
        /** @var User $actor */
        $actor = Auth::user();

        $user = $this->userService->createUser($request->validated(), $actor);

        return redirect()->route('users.show', $user)
            ->with('success', "User '{$user->name}' has been successfully registered with Role: {$user->role_name}.");
    }

    /**
     * Display the specified user profile and activity audit history.
     */
    public function show(User $user)
    {
        $this->authorize('view', $user);

        $user->load(['institution', 'roles']);

        // Fetch recent audit logs performed by this user
        $auditLogs = AuditLog::where('user_id', $user->id)
            ->orderBy('performed_at', 'desc')
            ->limit(15)
            ->get();

        return view('users.show', compact('user', 'auditLogs'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user)
    {
        $this->authorize('update', $user);

        /** @var User $actor */
        $actor = Auth::user();

        $userLevels = User::userLevels();
        $assignableRoles = User::assignableRolesFor($actor);

        // Include current user's role if not in assignable (e.g. self-editing)
        $currentRole = $user->roles->first()?->name;
        if ($currentRole && !in_array($currentRole, $assignableRoles, true)) {
            $assignableRoles[] = $currentRole;
        }

        // Institutions list - strictly scoped for non-treasury users
        if ($actor->isRestrictedToInstitution()) {
            if ((int)$user->institution_id !== (int)$actor->institution_id) {
                abort(403, 'A user from one institution must never edit another institution\'s records.');
            }
            $institutions = Institution::where('id', $actor->institution_id)->get();
        } else {
            $institutions = Institution::orderByRaw("CAST(REGEXP_REPLACE(IFNULL(head_no,'999'), '[^0-9]', '') AS UNSIGNED) ASC, head_no ASC, name ASC")->get();
        }

        $treasuryRoles = User::rolesForUserLevel('npc_treasury');
        $institutionRoles = User::rolesForUserLevel('provincial_institution');
        $designations = User::designations();
        $treasuryInstitution = UserService::resolveTreasuryInstitution();

        return view('users.edit', compact('user', 'userLevels', 'assignableRoles', 'institutions', 'treasuryRoles', 'institutionRoles', 'designations', 'treasuryInstitution'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        /** @var User $actor */
        $actor = Auth::user();

        $this->userService->updateUser($user, $request->validated(), $actor);

        return redirect()->route('users.show', $user)
            ->with('success', "User profile for '{$user->name}' has been updated successfully.");
    }

    /**
     * Toggle active/inactive status of the user account.
     */
    public function toggleStatus(User $user)
    {
        $this->authorize('toggleStatus', $user);

        /** @var User $actor */
        $actor = Auth::user();

        $newStatus = $this->userService->toggleStatus($user, $actor);
        $statusLabel = $newStatus ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "User account for '{$user->name}' has been {$statusLabel}.");
    }

    /**
     * Administrative password reset for the specified user.
     */
    public function resetPassword(Request $request, User $user)
    {
        $this->authorize('resetPassword', $user);

        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required'  => 'New password is required.',
            'password.min'       => 'New password must contain at least 8 characters.',
            'password.confirmed' => 'Password confirmation does not match.',
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        $this->userService->resetPassword($user, $request->password, $actor);

        return redirect()->back()
            ->with('success', "Password for user '{$user->name}' has been reset successfully.");
    }

    /**
     * Remove the specified user from storage, or deactivate if financial history exists (Requirement 12).
     */
    public function destroy(User $user)
    {
        $this->authorize('delete', $user);

        /** @var User $actor */
        $actor = Auth::user();

        $result = $this->userService->deleteUser($user, $actor);

        if ($result['status'] === 'deactivated') {
            return redirect()->route('users.index')
                ->with('warning', $result['message']);
        }

        return redirect()->route('users.index')
            ->with('success', $result['message']);
    }
}

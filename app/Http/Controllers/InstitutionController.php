<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstitutionRequest;
use App\Http\Requests\UpdateInstitutionRequest;
use App\Models\Institution;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InstitutionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of registered institutions – hierarchical + flat views.
     */
    public function index(Request $request)
    {
        $search   = $request->input('search');
        $typeFilter = $request->input('institution_type');
        $statusFilter = $request->input('status');
        $bankFilter = $request->input('bank_name');
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 15, 25, 50, 100])) {
            $perPage = 10;
        }

        $query = Institution::with('parent')
            ->withCount(['allocationDistributions', 'users']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('head_no', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('bank_name', 'like', "%{$search}%")
                  ->orWhere('branch_name', 'like', "%{$search}%")
                  ->orWhere('bank_account_name', 'like', "%{$search}%")
                  ->orWhere('account_number', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('hod_designation', 'like', "%{$search}%");
            });
        }

        if ($typeFilter) {
            $query->where('institution_type', $typeFilter);
        }

        if ($statusFilter !== null && $statusFilter !== '') {
            $query->where('is_active', $statusFilter === '1');
        }

        if ($bankFilter) {
            $query->where('bank_name', $bankFilter);
        }

        $user = Auth::user();
        if ($user && $user->isRestrictedToInstitution()) {
            $query->where('id', $user->institution_id);
        }

        $query->orderByRaw("CAST(REGEXP_REPLACE(IFNULL(head_no,'999'), '[^0-9]', '') AS UNSIGNED) ASC, head_no ASC, name ASC");

        $institutions = $query->paginate($perPage)->withQueryString();

        // Metrics
        if ($user && $user->isRestrictedToInstitution()) {
            $totalCount     = 1;
            $activeCount    = Institution::where('id', $user->institution_id)->where('is_active', true)->count();
            $withBankCount  = Institution::where('id', $user->institution_id)->whereNotNull('account_number')->where('account_number', '!=', '')->count();
            $uniqueBanks    = Institution::where('id', $user->institution_id)->whereNotNull('bank_name')->where('bank_name', '!=', '')->pluck('bank_name')->sort()->values();
            $typeCounts     = Institution::where('id', $user->institution_id)->selectRaw('institution_type, COUNT(*) as cnt')->groupBy('institution_type')->pluck('cnt', 'institution_type');
        } else {
            $totalCount     = Institution::count();
            $activeCount    = Institution::where('is_active', true)->count();
            $withBankCount  = Institution::whereNotNull('account_number')->where('account_number', '!=', '')->count();
            $uniqueBanks    = Institution::whereNotNull('bank_name')->where('bank_name', '!=', '')->distinct()->pluck('bank_name')->sort()->values();
            $typeCounts     = Institution::selectRaw('institution_type, COUNT(*) as cnt')->groupBy('institution_type')->pluck('cnt', 'institution_type');
        }
        $institutionTypes = Institution::institutionTypes();

        return view('institutions.index', compact(
            'institutions',
            'totalCount',
            'activeCount',
            'withBankCount',
            'uniqueBanks',
            'typeCounts',
            'institutionTypes',
            'perPage'
        ));
    }

    /**
     * Show the institution registration form.
     */
    public function create()
    {
        $user = Auth::user();
        if ($user && ($user->isRestrictedToInstitution() || !$user->isCentralTreasury())) {
            abort(403, 'Only Central Treasury administrators can register institutions.');
        }

        $defaultBanks = Institution::bankList();

        $institutionTypes = Institution::institutionTypes();
        $parents = Institution::topLevel()->orderBy('name')->get();

        return view('institutions.create', compact('defaultBanks', 'institutionTypes', 'parents'));
    }

    /**
     * Store a newly registered institution in storage.
     */
    public function store(StoreInstitutionRequest $request)
    {
        $user = Auth::user();
        if ($user && ($user->isRestrictedToInstitution() || !$user->isCentralTreasury())) {
            abort(403, 'Only Central Treasury administrators can register institutions.');
        }

        $validated = $request->validated();

        $institution = DB::transaction(function () use ($validated) {
            $headNo = strtoupper(trim($validated['head_no'] ?? $validated['vote_code'] ?? $validated['finance_code'] ?? ''));
            $instType = $validated['institution_type'] ?? 'provincial_department';
            if ($instType === 'ministry') $instType = 'provincial_ministry';
            if ($instType === 'department') $instType = 'provincial_department';

            $data = [
                'name'              => $validated['name'],
                'head_no'           => $headNo,
                'institution_type'  => $instType,
                'parent_id'         => $validated['parent_id'] ?? null,
                'hod_designation'   => $validated['hod_designation'] ?? $validated['head_title'] ?? null,
                'address'           => $validated['address'],
                'email'             => strtolower(trim($validated['email'])),
                'phone_number'      => trim($validated['phone_number']),
                'bank_name'         => trim($validated['bank_name']),
                'branch_name'       => isset($validated['branch_name']) && trim($validated['branch_name']) !== '' ? trim($validated['branch_name']) : null,
                'bank_account_name' => trim($validated['bank_account_name']),
                'account_number'    => trim($validated['account_number']),
                'is_active'         => isset($validated['is_active']) ? (bool)$validated['is_active'] : true,
            ];

            $inst = Institution::create($data);

            AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => 'REGISTER_INSTITUTION',
                'table_name'   => 'institutions',
                'record_id'    => $inst->id,
                'old_values'   => null,
                'new_values'   => $inst->toArray(),
                'performed_at' => now(),
            ]);

            return $inst;
        });

        return redirect()->route('institutions.show', $institution)
            ->with('success', "Institution '{$institution->name}' has been successfully registered with Financial Head: {$institution->financial_head_no}.");
    }

    /**
     * Display the specified institution profile.
     */
    public function show(Institution $institution)
    {
        $user = Auth::user();
        if ($user && $user->isRestrictedToInstitution() && (int)$institution->id !== (int)$user->institution_id) {
            abort(403, 'A user from one institution must never view another institution\'s records.');
        }

        $institution->load([
            'users',
            'allocationDistributions' => function ($q) {
                $q->with(['vote', 'financialYear'])->orderBy('distributed_at', 'desc')->limit(10);
            },
        ]);

        $totalAllocated = $institution->allocationDistributions()->where('status', 'approved')->sum('amount');
        $distributionCount = $institution->allocationDistributions()->count();

        return view('institutions.show', compact('institution', 'totalAllocated', 'distributionCount'));
    }

    /**
     * Show the form for editing the specified institution.
     */
    public function edit(Institution $institution)
    {
        $user = Auth::user();
        if ($user && $user->isRestrictedToInstitution() && (int)$institution->id !== (int)$user->institution_id) {
            abort(403, 'A user from one institution must never edit another institution\'s records.');
        }

        $defaultBanks = Institution::bankList();

        $institutionTypes = Institution::institutionTypes();
        $parents = Institution::topLevel()->where('id', '!=', $institution->id)->orderBy('name')->get();

        return view('institutions.edit', compact('institution', 'defaultBanks', 'institutionTypes', 'parents'));
    }

    /**
     * Update the specified institution in storage.
     */
    public function update(UpdateInstitutionRequest $request, Institution $institution)
    {
        $user = Auth::user();
        if ($user && $user->isRestrictedToInstitution()) {
            if ((int)$institution->id !== (int)$user->institution_id) {
                abort(403, 'A user from one institution must never edit another institution\'s records.');
            }
        }

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $institution) {
            $oldValues = $institution->toArray();
            $headNo = strtoupper(trim($validated['head_no'] ?? $validated['vote_code'] ?? $validated['finance_code'] ?? $institution->head_no));

            $instType = $validated['institution_type'] ?? $institution->institution_type ?? 'provincial_department';
            if ($instType === 'ministry') $instType = 'provincial_ministry';
            if ($instType === 'department') $instType = 'provincial_department';

            $institution->update([
                'name'              => $validated['name'],
                'head_no'           => $headNo,
                'institution_type'  => $instType,
                'parent_id'         => $validated['parent_id'] ?? $institution->parent_id,
                'hod_designation'   => $validated['hod_designation'] ?? $validated['head_title'] ?? $institution->hod_designation,
                'address'           => $validated['address'],
                'email'             => strtolower(trim($validated['email'])),
                'phone_number'      => trim($validated['phone_number']),
                'bank_name'         => trim($validated['bank_name']),
                'branch_name'       => isset($validated['branch_name']) && trim($validated['branch_name']) !== '' ? trim($validated['branch_name']) : null,
                'bank_account_name' => trim($validated['bank_account_name']),
                'account_number'    => trim($validated['account_number']),
                'is_active'         => isset($validated['is_active']) ? (bool)$validated['is_active'] : false,
            ]);

            AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => 'UPDATE_INSTITUTION',
                'table_name'   => 'institutions',
                'record_id'    => $institution->id,
                'old_values'   => $oldValues,
                'new_values'   => $institution->fresh()->toArray(),
                'performed_at' => now(),
            ]);
        });

        return redirect()->route('institutions.show', $institution)
            ->with('success', "Institution '{$institution->name}' updated successfully.");
    }

    /**
     * Remove or deactivate the specified institution from storage.
     */
    public function destroy(Institution $institution)
    {
        $user = Auth::user();
        if ($user && ($user->isRestrictedToInstitution() || !$user->isTreasuryAdmin())) {
            abort(403, 'Only Central Treasury administrators are authorized to deactivate or delete institutions.');
        }

        $hasDistributions = $institution->allocationDistributions()->exists();
        $hasUsers = $institution->users()->exists();

        if ($hasDistributions || $hasUsers) {
            // Cannot hard-delete due to foreign key constraints and financial audit trail
            $institution->update(['is_active' => false]);

            AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => 'DEACTIVATE_INSTITUTION',
                'table_name'   => 'institutions',
                'record_id'    => $institution->id,
                'old_values'   => ['is_active' => true],
                'new_values'   => ['is_active' => false],
                'performed_at' => now(),
            ]);

            return redirect()->route('institutions.index')
                ->with('info', "Institution '{$institution->name}' has existing financial records or users, so its status was safely changed to Inactive instead of deletion.");
        }

        $oldValues = $institution->toArray();
        $name = $institution->name;
        $institution->delete();

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => 'DELETE_INSTITUTION',
            'table_name'   => 'institutions',
            'record_id'    => $oldValues['id'],
            'old_values'   => $oldValues,
            'new_values'   => null,
            'performed_at' => now(),
        ]);

        return redirect()->route('institutions.index')
            ->with('success', "Institution '{$name}' was permanently deleted.");
    }
}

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
        $viewMode = $request->input('view', 'hierarchy'); // 'hierarchy' | 'flat'

        $query = Institution::with('parent')
            ->withCount(['allocationDistributions', 'users']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('vote_code', 'like', "%{$search}%")
                  ->orWhere('finance_code', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('head_name', 'like', "%{$search}%")
                  ->orWhere('head_title', 'like', "%{$search}%");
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

        // For hierarchy view, only show top-level (parents load children separately)
        if ($viewMode === 'hierarchy' && !$search && !$typeFilter) {
            $query->whereNull('parent_id');
        }

        $query->orderByRaw("CAST(REGEXP_REPLACE(IFNULL(vote_code,'999'), '[^0-9]', '') AS UNSIGNED) ASC, vote_code ASC, name ASC");

        $institutions = $query->paginate(30)->appends($request->query());

        // Metrics
        $totalCount     = Institution::count();
        $activeCount    = Institution::where('is_active', true)->count();
        $withBankCount  = Institution::whereNotNull('account_number')->where('account_number', '!=', '')->count();
        $uniqueBanks    = Institution::whereNotNull('bank_name')->where('bank_name', '!=', '')->distinct()->pluck('bank_name')->sort()->values();
        $typeCounts     = Institution::selectRaw('institution_type, COUNT(*) as cnt')->groupBy('institution_type')->pluck('cnt', 'institution_type');

        return view('institutions.index', compact(
            'institutions',
            'totalCount',
            'activeCount',
            'withBankCount',
            'uniqueBanks',
            'typeCounts',
            'viewMode'
        ));
    }

    /**
     * Show the institution registration form.
     */
    public function create()
    {
        $defaultBanks = [
            'Bank of Ceylon',
            "People's Bank",
            'Commercial Bank of Ceylon',
            'Hatton National Bank',
            'Sampath Bank',
            'National Savings Bank (NSB)',
            'Seylan Bank',
            'DFCC Bank',
            'Nations Trust Bank',
            'Pan Asia Banking Corporation',
            'Union Bank of Colombo',
        ];

        return view('institutions.create', compact('defaultBanks'));
    }

    /**
     * Store a newly registered institution in storage.
     */
    public function store(StoreInstitutionRequest $request)
    {
        $validated = $request->validated();

        $institution = DB::transaction(function () use ($validated) {
            $data = [
                'name'              => $validated['name'],
                'finance_code'      => strtoupper(trim($validated['finance_code'])),
                'code'              => strtoupper(trim($validated['finance_code'])), // keep code synced
                'address'           => $validated['address'],
                'email'             => strtolower(trim($validated['email'])),
                'phone_number'      => trim($validated['phone_number']),
                'bank_name'         => trim($validated['bank_name']),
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
            ->with('success', "Institution '{$institution->name}' has been successfully registered with Financial Head: {$institution->finance_code}.");
    }

    /**
     * Display the specified institution profile.
     */
    public function show(Institution $institution)
    {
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
        $defaultBanks = [
            'Bank of Ceylon',
            "People's Bank",
            'Commercial Bank of Ceylon',
            'Hatton National Bank',
            'Sampath Bank',
            'National Savings Bank (NSB)',
            'Seylan Bank',
            'DFCC Bank',
            'Nations Trust Bank',
            'Pan Asia Banking Corporation',
            'Union Bank of Colombo',
        ];

        return view('institutions.edit', compact('institution', 'defaultBanks'));
    }

    /**
     * Update the specified institution in storage.
     */
    public function update(UpdateInstitutionRequest $request, Institution $institution)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $institution) {
            $oldValues = $institution->toArray();

            $institution->update([
                'name'              => $validated['name'],
                'finance_code'      => strtoupper(trim($validated['finance_code'])),
                'code'              => strtoupper(trim($validated['finance_code'])),
                'address'           => $validated['address'],
                'email'             => strtolower(trim($validated['email'])),
                'phone_number'      => trim($validated['phone_number']),
                'bank_name'         => trim($validated['bank_name']),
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

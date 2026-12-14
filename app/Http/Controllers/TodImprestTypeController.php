<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTodImprestTypeRequest;
use App\Http\Requests\UpdateTodImprestTypeRequest;
use App\Models\TodImprestType;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TodImprestTypeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user && ($user->isRestrictedToInstitution() || !$user->isCentralTreasury())) {
                abort(403, 'TOD Imprest configuration is restricted to Central Treasury Administrators.');
            }
            return $next($request);
        });
    }

    /**
     * Display a listing of TOD Imprest Types and their Sub-Types.
     */
    public function index(Request $request)
    {
        $search   = $request->input('search');
        $category = $request->input('category');

        $query = TodImprestType::with(['subTypes' => function ($q) {
            $q->withCount(['imprestReceiptItems', 'subTypeImprestReceiptItems']);
        }])
        ->withCount(['imprestReceiptItems', 'subTypeImprestReceiptItems'])
        ->mainTypes()
        ->orderBy('sort_order')
        ->orderBy('name');

        if ($category) {
            $query->where('category', $category);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhereHas('subTypes', function ($subQ) use ($search) {
                      $subQ->where('name', 'like', "%{$search}%")
                           ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        $mainTypes = $query->get();

        // Metrics
        $totalMainTypes = TodImprestType::mainTypes()->count();
        $totalSubTypes  = TodImprestType::onlySubTypes()->count();
        $activeTypes    = TodImprestType::active()->count();

        return view('tod_imprest_types.index', compact(
            'mainTypes',
            'totalMainTypes',
            'totalSubTypes',
            'activeTypes'
        ));
    }

    /**
     * Show the form for creating a new Imprest Type or Sub-Type.
     */
    public function create(Request $request)
    {
        $mainTypes = TodImprestType::mainTypes()->active()->orderBy('name')->get();
        $preselectedParentId = $request->input('parent_id');

        return view('tod_imprest_types.create', compact('mainTypes', 'preselectedParentId'));
    }

    /**
     * Store a newly created Imprest Type or Sub-Type in storage.
     */
    public function store(StoreTodImprestTypeRequest $request)
    {
        $validated = $request->validated();

        // If parent_id is set, inherit category from parent if needed
        if (!empty($validated['parent_id'])) {
            $parent = TodImprestType::find($validated['parent_id']);
            if ($parent && empty($validated['category'])) {
                $validated['category'] = $parent->category;
            }
        }

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $type = TodImprestType::create($validated);

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => 'CREATE_TOD_IMPREST_TYPE',
            'table_name'   => 'tod_imprest_types',
            'record_id'    => $type->id,
            'old_values'   => null,
            'new_values'   => $type->toArray(),
            'performed_at' => now(),
        ]);

        return redirect()->route('tod-imprest-types.index')
            ->with('success', "Imprest " . ($type->isSubType() ? "Sub-Type" : "Main Type") . " '{$type->name}' has been created successfully.");
    }

    /**
     * Show the form for editing the specified Imprest Type.
     */
    public function edit(TodImprestType $todImprestType)
    {
        $mainTypes = TodImprestType::mainTypes()
            ->where('id', '!=', $todImprestType->id)
            ->active()
            ->orderBy('name')
            ->get();

        return view('tod_imprest_types.edit', compact('todImprestType', 'mainTypes'));
    }

    /**
     * Update the specified Imprest Type in storage.
     */
    public function update(UpdateTodImprestTypeRequest $request, TodImprestType $todImprestType)
    {
        $validated = $request->validated();
        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $oldValues = $todImprestType->toArray();
        $todImprestType->update($validated);

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => 'UPDATE_TOD_IMPREST_TYPE',
            'table_name'   => 'tod_imprest_types',
            'record_id'    => $todImprestType->id,
            'old_values'   => $oldValues,
            'new_values'   => $todImprestType->fresh()->toArray(),
            'performed_at' => now(),
        ]);

        return redirect()->route('tod-imprest-types.index')
            ->with('success', "Imprest Type '{$todImprestType->name}' updated successfully.");
    }

    /**
     * Remove or safely deactivate the specified Imprest Type.
     */
    public function destroy(TodImprestType $todImprestType)
    {
        $hasReceipts = $todImprestType->imprestReceipts()->exists()
            || $todImprestType->subTypeImprestReceipts()->exists()
            || $todImprestType->imprestReceiptItems()->exists()
            || $todImprestType->subTypeImprestReceiptItems()->exists();

        $hasChildren = $todImprestType->subTypes()->exists();

        if ($hasReceipts || $hasChildren) {
            $todImprestType->update(['is_active' => false]);

            AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => 'DEACTIVATE_TOD_IMPREST_TYPE',
                'table_name'   => 'tod_imprest_types',
                'record_id'    => $todImprestType->id,
                'old_values'   => ['is_active' => true],
                'new_values'   => ['is_active' => false],
                'performed_at' => now(),
            ]);

            return redirect()->route('tod-imprest-types.index')
                ->with('info', "Imprest Type '{$todImprestType->name}' is associated with existing records or sub-types, so its status was safely set to Inactive.");
        }

        $name = $todImprestType->name;
        $todImprestType->delete();

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => 'DELETE_TOD_IMPREST_TYPE',
            'table_name'   => 'tod_imprest_types',
            'record_id'    => $todImprestType->id,
            'old_values'   => null,
            'new_values'   => null,
            'performed_at' => now(),
        ]);

        return redirect()->route('tod-imprest-types.index')
            ->with('success', "Imprest Type '{$name}' was permanently deleted.");
    }

    /**
     * AJAX endpoint returning sub-types for a given main type.
     */
    public function apiSubTypes(int $parentId)
    {
        $subTypes = TodImprestType::where('parent_id', $parentId)
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'category', 'description']);

        return response()->json($subTypes);
    }
}

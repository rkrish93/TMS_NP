<?php

namespace App\Http\Controllers;

use App\Models\ImprestTypeSetting;
use App\Models\SubProject;
use App\Models\Vote;
use App\Models\FinancialHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImprestTypeSettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if (!$user || !$user->canAccessMenu('manage-imprest-type-settings')) {
                abort(403, 'Unauthorized: You do not have permission to manage Imprest Type Settings.');
            }
            return $next($request);
        });
    }

    /**
     * Display Settings -> Imprest Types configuration page.
     */
    public function index(Request $request)
    {
        $activeTab = $request->input('category', 'all');

        $query = ImprestTypeSetting::with(['subProject', 'createdBy'])
            ->orderBy('category')
            ->orderBy('id', 'desc');

        if (in_array($activeTab, ['recurrent', 'capital', 'line_ministry'], true)) {
            $query->where('category', $activeTab);
        }

        $settings = $query->get();

        $counts = [
            'all'           => ImprestTypeSetting::count(),
            'recurrent'     => ImprestTypeSetting::where('category', ImprestTypeSetting::CATEGORY_RECURRENT)->count(),
            'capital'       => ImprestTypeSetting::where('category', ImprestTypeSetting::CATEGORY_CAPITAL)->count(),
            'line_ministry' => ImprestTypeSetting::where('category', ImprestTypeSetting::CATEGORY_LINE_MINISTRY)->count(),
        ];

        $subProjects = SubProject::where('is_active', true)
            ->orderByRaw('CAST(code AS UNSIGNED) ASC, code ASC')
            ->get();

        // Distinct Recurrent Object Codes (< 2000) from Votes & Financial Heads (e.g. 1001, 1002, 1003...)
        $recurrentObjects = Vote::whereNotNull('object_code')
            ->whereRaw('CAST(object_code AS UNSIGNED) < 2000')
            ->select('object_code', 'description')
            ->distinct()
            ->orderByRaw('CAST(object_code AS UNSIGNED) ASC, object_code ASC')
            ->get()
            ->unique('object_code')
            ->values();

        if ($recurrentObjects->isEmpty()) {
            $recurrentObjects = FinancialHead::whereRaw('CAST(code AS UNSIGNED) < 2000')
                ->orderByRaw('CAST(code AS UNSIGNED) ASC')
                ->get()
                ->map(fn($h) => (object) ['object_code' => $h->code, 'description' => $h->description]);
        }

        return view('settings.imprest_types.index', compact(
            'settings',
            'counts',
            'activeTab',
            'subProjects',
            'recurrentObjects'
        ));
    }

    /**
     * Store a new Imprest Type setting (Recurrent with multiple object codes + common name, Capital with sub-project, or Line Ministry custom).
     */
    public function store(Request $request)
    {
        $category = $request->input('category');

        // Support legacy single `object_code` or new `object_codes[]` multi-select
        if ($category === ImprestTypeSetting::CATEGORY_RECURRENT && !$request->has('object_codes') && $request->filled('object_code')) {
            $request->merge(['object_codes' => [trim((string) $request->input('object_code'))]]);
        }

        $rules = [
            'category'    => ['required', 'in:recurrent,capital,line_ministry'],
            'description' => ['nullable', 'string', 'max:500'],
        ];

        if ($category === ImprestTypeSetting::CATEGORY_RECURRENT) {
            $rules['sub_project_id'] = ['required', 'exists:sub_projects,id'];
            $rules['object_codes']   = ['required', 'array', 'min:1'];
            $rules['object_codes.*'] = ['required', 'string', 'max:20'];
            $rules['name']           = ['required', 'string', 'max:255'];
        } else {
            // Both Capital and Line Ministry depend on Sub-Project
            $rules['sub_project_id'] = ['required', 'exists:sub_projects,id'];
            $rules['name']           = ['nullable', 'string', 'max:255'];
        }

        $validated = $request->validate($rules, [
            'category.required'       => 'Please select an Imprest Type category.',
            'sub_project_id.required' => 'Please select a Sub-Project.',
            'object_codes.required'   => 'Please select at least one Object Code (e.g. 1001, 1002, 1003) for Recurrent Imprest.',
            'object_codes.min'        => 'Please select at least one Object Code for Recurrent Imprest.',
            'name.required'           => 'Please enter a Common Name (e.g. PE - Personal Emoluments).',
        ]);

        $subProject = !empty($validated['sub_project_id']) ? SubProject::find($validated['sub_project_id']) : null;
        $objectCodes = $category === ImprestTypeSetting::CATEGORY_RECURRENT
            ? array_values(array_unique(array_filter(array_map('trim', $validated['object_codes']))))
            : [];
        sort($objectCodes, SORT_NATURAL);
        $objectCodeSummary = !empty($objectCodes)
            ? \Illuminate\Support\Str::limit(implode(', ', $objectCodes), 185, '...')
            : null;

        $name = trim((string) ($validated['name'] ?? ''));
        if ($name === '' && in_array($category, [ImprestTypeSetting::CATEGORY_CAPITAL, ImprestTypeSetting::CATEGORY_LINE_MINISTRY], true) && $subProject) {
            $name = $subProject->name;
        }

        // Prevent duplicate Capital/Line Ministry sub-project or duplicate Recurrent common name under same sub-project
        if ($category === ImprestTypeSetting::CATEGORY_RECURRENT) {
            $exists = ImprestTypeSetting::where('category', ImprestTypeSetting::CATEGORY_RECURRENT)
                ->where('sub_project_id', $subProject->id)
                ->where('name', $name)
                ->exists();
            if ($exists) {
                return redirect()->back()->withInput()->with('error', "Recurrent Imprest Type '{$name}' under Sub-Project {$subProject->code} already exists.");
            }
        } elseif (in_array($category, [ImprestTypeSetting::CATEGORY_CAPITAL, ImprestTypeSetting::CATEGORY_LINE_MINISTRY], true)) {
            $exists = ImprestTypeSetting::where('category', $category)
                ->where('sub_project_id', $subProject->id)
                ->exists();
            if ($exists) {
                $catLabel = $category === ImprestTypeSetting::CATEGORY_CAPITAL ? 'Capital' : 'Line Ministry';
                return redirect()->back()->withInput()->with('error', "{$catLabel} Imprest Type for Sub-Project {$subProject->code} ({$subProject->name}) is already configured.");
            }
        }

        $setting = ImprestTypeSetting::create([
            'category'           => $category,
            'sub_project_id'     => $subProject?->id,
            'object_code'        => $objectCodeSummary,
            'object_codes'       => !empty($objectCodes) ? $objectCodes : null,
            'name'               => $name,
            'description'        => $validated['description'] ?? null,
            'is_active'          => true,
            'created_by_user_id' => Auth::id(),
        ]);

        return redirect()->route('settings.imprest-types.index', ['category' => $category])
            ->with('success', "{$setting->category_label} Imprest Type '{$setting->name}' saved successfully.");
    }

    /**
     * Update an existing Imprest Type setting (including multi-select object codes for Recurrent).
     */
    public function update(Request $request, ImprestTypeSetting $imprestTypeSetting)
    {
        $rules = [
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active'   => ['nullable', 'boolean'],
        ];

        if ($imprestTypeSetting->category === ImprestTypeSetting::CATEGORY_RECURRENT && $request->has('object_codes')) {
            $rules['object_codes']   = ['required', 'array', 'min:1'];
            $rules['object_codes.*'] = ['required', 'string', 'max:20'];
        }

        $validated = $request->validate($rules);

        $updateData = [
            'name'        => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active'   => $request->has('is_active') ? (bool) $request->input('is_active') : $imprestTypeSetting->is_active,
        ];

        if ($imprestTypeSetting->category === ImprestTypeSetting::CATEGORY_RECURRENT && !empty($validated['object_codes'])) {
            $codes = array_values(array_unique(array_filter(array_map('trim', $validated['object_codes']))));
            sort($codes, SORT_NATURAL);
            $updateData['object_codes'] = $codes;
            $updateData['object_code']  = \Illuminate\Support\Str::limit(implode(', ', $codes), 185, '...');
        }

        $imprestTypeSetting->update($updateData);

        return redirect()->route('settings.imprest-types.index', ['category' => $imprestTypeSetting->category])
            ->with('success', "Imprest Type '{$imprestTypeSetting->name}' updated successfully.");
    }

    /**
     * Delete an Imprest Type setting.
     */
    public function destroy(ImprestTypeSetting $imprestTypeSetting)
    {
        $category = $imprestTypeSetting->category;
        $label = $imprestTypeSetting->name;

        // Non-Super-Admins cannot hard-delete an active item linked to existing imprests (soft-deactivate first)
        if ($imprestTypeSetting->requestItems()->exists() && !Auth::user()->isSuperAdmin() && $imprestTypeSetting->is_active) {
            $imprestTypeSetting->update(['is_active' => false]);
            return redirect()->route('settings.imprest-types.index', ['category' => $category])
                ->with('info', "'{$label}' is linked to existing imprest requests, so it was marked Inactive.");
        }

        // Safely delete (FK imprest_type_setting_id has nullOnDelete, preserving historical item_name & amounts)
        $imprestTypeSetting->delete();

        return redirect()->route('settings.imprest-types.index', ['category' => $category])
            ->with('success', "Imprest Type '{$label}' deleted successfully.");
    }
}

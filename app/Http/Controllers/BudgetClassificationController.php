<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ObjectCode;
use App\Models\Programme;
use App\Models\Project;
use App\Models\SubProject;
use App\Models\Vote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BudgetClassificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function authorizeSuperAdmin(): void
    {
        $user = Auth::user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Access Restricted. Only Super Administrators have permission to view or manage Budget Classification Masters.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeSuperAdmin();

        $activeTab = $request->input('tab', 'programmes');
        if (!in_array($activeTab, ['programmes', 'projects', 'sub_projects', 'object_codes'])) {
            $activeTab = 'programmes';
        }

        // 1. Programmes
        $programmes = Programme::orderByRaw('CAST(code AS UNSIGNED) ASC, code ASC')->get();
        $programmeStats = Vote::select('programme', DB::raw('COUNT(*) as vote_count'), DB::raw('SUM(initial_budget_2026) as total_budget'))
            ->groupBy('programme')
            ->get()
            ->keyBy('programme');

        // 2. Projects
        $projects = Project::orderByRaw('CAST(code AS UNSIGNED) ASC, code ASC')->get();
        $projectStats = Vote::select('project', DB::raw('COUNT(*) as vote_count'), DB::raw('SUM(initial_budget_2026) as total_budget'))
            ->groupBy('project')
            ->get()
            ->keyBy('project');

        // 3. Sub-Projects
        $subProjects = SubProject::orderByRaw('CAST(code AS UNSIGNED) ASC, code ASC')->get();
        $subProjectStats = Vote::select('sub_project', DB::raw('COUNT(*) as vote_count'), DB::raw('SUM(initial_budget_2026) as total_budget'))
            ->groupBy('sub_project')
            ->get()
            ->keyBy('sub_project');

        // 4. Object Codes (table: object_code)
        $objectCodes = ObjectCode::orderByRaw('CAST(code AS UNSIGNED) ASC, code ASC')->get();
        $objectCodeStats = Vote::select('object_code', DB::raw('COUNT(*) as vote_count'), DB::raw('SUM(initial_budget_2026) as total_budget'))
            ->whereNotNull('object_code')
            ->groupBy('object_code')
            ->get()
            ->keyBy('object_code');

        return view('budget_classifications.index', compact(
            'programmes',
            'projects',
            'subProjects',
            'objectCodes',
            'programmeStats',
            'projectStats',
            'subProjectStats',
            'objectCodeStats',
            'activeTab'
        ));
    }

    // --- PROGRAMMES ---
    public function storeProgramme(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:programmes,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        Programme::create([
            'code' => trim($validated['code']),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('budget-classifications.index', ['tab' => 'programmes'])
            ->with('success', "Programme code '{$validated['code']}' created successfully.");
    }

    public function updateProgramme(Request $request, Programme $programme)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $programme->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->has('is_active') ? (bool)$request->input('is_active') : true,
        ]);

        return redirect()->route('budget-classifications.index', ['tab' => 'programmes'])
            ->with('success', "Programme '{$programme->code}' updated successfully.");
    }

    public function destroyProgramme(Programme $programme)
    {
        $this->authorizeSuperAdmin();

        $oldValues = $programme->toArray();
        $code = $programme->formatted_code;
        $name = $programme->name;

        DB::transaction(function () use ($programme, $oldValues) {
            $recordId = $programme->id;
            $programme->delete();

            AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => 'DELETE_PROGRAMME',
                'table_name'   => 'programmes',
                'record_id'    => $recordId,
                'old_values'   => $oldValues,
                'new_values'   => null,
                'performed_at' => now(),
            ]);
        });

        return redirect()->route('budget-classifications.index', ['tab' => 'programmes'])
            ->with('success', "Programme '{$code} - {$name}' deleted successfully.");
    }

    // --- PROJECTS ---
    public function storeProject(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:projects,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        Project::create([
            'code' => trim($validated['code']),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('budget-classifications.index', ['tab' => 'projects'])
            ->with('success', "Project code '{$validated['code']}' created successfully.");
    }

    public function updateProject(Request $request, Project $project)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $project->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->has('is_active') ? (bool)$request->input('is_active') : true,
        ]);

        return redirect()->route('budget-classifications.index', ['tab' => 'projects'])
            ->with('success', "Project '{$project->code}' updated successfully.");
    }

    public function destroyProject(Project $project)
    {
        $this->authorizeSuperAdmin();

        $oldValues = $project->toArray();
        $code = $project->formatted_code;
        $name = $project->name;

        DB::transaction(function () use ($project, $oldValues) {
            $recordId = $project->id;
            $project->delete();

            AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => 'DELETE_PROJECT',
                'table_name'   => 'projects',
                'record_id'    => $recordId,
                'old_values'   => $oldValues,
                'new_values'   => null,
                'performed_at' => now(),
            ]);
        });

        return redirect()->route('budget-classifications.index', ['tab' => 'projects'])
            ->with('success', "Project '{$code} - {$name}' deleted successfully.");
    }

    // --- SUB-PROJECTS ---
    public function storeSubProject(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:sub_projects,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        SubProject::create([
            'code' => trim($validated['code']),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('budget-classifications.index', ['tab' => 'sub_projects'])
            ->with('success', "Sub-Project code '{$validated['code']}' created successfully.");
    }

    public function updateSubProject(Request $request, SubProject $subProject)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $subProject->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->has('is_active') ? (bool)$request->input('is_active') : true,
        ]);

        return redirect()->route('budget-classifications.index', ['tab' => 'sub_projects'])
            ->with('success', "Sub-Project '{$subProject->code}' updated successfully.");
    }

    public function destroySubProject(SubProject $subProject)
    {
        $this->authorizeSuperAdmin();

        $oldValues = $subProject->toArray();
        $code = is_numeric($subProject->code) ? sprintf('%03d', (int)$subProject->code) : $subProject->code;
        $name = $subProject->name;

        DB::transaction(function () use ($subProject, $oldValues) {
            $recordId = $subProject->id;
            $subProject->delete();

            AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => 'DELETE_SUB_PROJECT',
                'table_name'   => 'sub_projects',
                'record_id'    => $recordId,
                'old_values'   => $oldValues,
                'new_values'   => null,
                'performed_at' => now(),
            ]);
        });

        return redirect()->route('budget-classifications.index', ['tab' => 'sub_projects'])
            ->with('success', "Sub-Project '{$code} - {$name}' deleted successfully.");
    }

    // --- OBJECT CODES (table: object_code) ---
    public function storeObjectCode(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'code'        => 'required|string|max:20|unique:object_code,code',
            'description' => 'required|string|max:255',
        ]);

        $objectCode = ObjectCode::create([
            'code'        => trim($validated['code']),
            'description' => trim($validated['description']),
            'is_active'   => true,
        ]);

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => 'CREATE_OBJECT_CODE',
            'table_name'   => 'object_code',
            'record_id'    => $objectCode->id,
            'old_values'   => null,
            'new_values'   => $objectCode->toArray(),
            'performed_at' => now(),
        ]);

        return redirect()->route('budget-classifications.index', ['tab' => 'object_codes'])
            ->with('success', "Object Code '{$objectCode->code} - {$objectCode->description}' created successfully.");
    }

    public function updateObjectCode(Request $request, ObjectCode $objectCode)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'description' => 'required|string|max:255',
            'is_active'   => 'nullable|boolean',
        ]);

        $oldValues = $objectCode->toArray();

        $objectCode->update([
            'description' => trim($validated['description']),
            'is_active'   => $request->has('is_active') ? (bool)$request->input('is_active') : false,
        ]);

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => 'UPDATE_OBJECT_CODE',
            'table_name'   => 'object_code',
            'record_id'    => $objectCode->id,
            'old_values'   => $oldValues,
            'new_values'   => $objectCode->fresh()->toArray(),
            'performed_at' => now(),
        ]);

        return redirect()->route('budget-classifications.index', ['tab' => 'object_codes'])
            ->with('success', "Object Code '{$objectCode->code}' updated successfully.");
    }

    public function destroyObjectCode(ObjectCode $objectCode)
    {
        $this->authorizeSuperAdmin();

        // Check linked financial records before deleting to avoid FK constraint errors
        $linkedCount = $objectCode->budgetAllocations()->count()
            + $objectCode->supplementaryAllocations()->count()
            + $objectCode->allocationDistributions()->count()
            + $objectCode->imprestRequests()->count()
            + $objectCode->institutionImprestRequests()->count();

        if ($linkedCount > 0) {
            return redirect()->route('budget-classifications.index', ['tab' => 'object_codes'])
                ->with('error', "Cannot delete Object Code '{$objectCode->code} - {$objectCode->description}' because it is referenced by {$linkedCount} budget/imprest record(s). Please mark it Inactive instead.");
        }

        $oldValues = $objectCode->toArray();
        $code = $objectCode->code;
        $desc = $objectCode->description;

        DB::transaction(function () use ($objectCode, $oldValues) {
            $recordId = $objectCode->id;
            $objectCode->delete();

            AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => 'DELETE_OBJECT_CODE',
                'table_name'   => 'object_code',
                'record_id'    => $recordId,
                'old_values'   => $oldValues,
                'new_values'   => null,
                'performed_at' => now(),
            ]);
        });

        return redirect()->route('budget-classifications.index', ['tab' => 'object_codes'])
            ->with('success', "Object Code '{$code} - {$desc}' deleted successfully.");
    }
}

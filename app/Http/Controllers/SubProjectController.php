<?php

namespace App\Http\Controllers;

use App\Models\SubProject;
use App\Models\Vote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SubProjectController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Access Restricted. Only Super Administrators have permission to view or manage Budget Classification Masters.');
        }

        return redirect()->route('budget-classifications.index', ['tab' => 'sub_projects']);
    }

    public function store(Request $request)
    {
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

        return redirect()->route('sub-projects.index')
            ->with('success', "Sub-Project code '{$validated['code']}' created successfully.");
    }

    public function update(Request $request, SubProject $subProject)
    {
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

        return redirect()->route('sub-projects.index')
            ->with('success', "Sub-Project '{$subProject->code}' updated successfully.");
    }
}

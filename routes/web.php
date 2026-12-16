<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BudgetAllocationController;
use App\Http\Controllers\SupplementaryAllocationController;
use App\Http\Controllers\AllocationDistributionController;
use App\Http\Controllers\AllocationRevisionController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\InstitutionImprestRequestController;
use App\Http\Controllers\TodImprestController;
use App\Http\Controllers\TodImprestTypeController;
use App\Http\Controllers\ProvincialGrantAllocationController;
use App\Http\Controllers\SubProjectController;
use App\Http\Controllers\BudgetClassificationController;
use App\Http\Controllers\BudgetVoteController;

/*
|--------------------------------------------------------------------------
| Web Routes - NPC Treasury Management System (NPC-TMS)
|--------------------------------------------------------------------------
*/

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/quick-login/{role}', [AuthController::class, 'quickLogin'])->name('quick-login');

// Protected Routes
Route::middleware(['auth'])->group(function () {
    // Default Root & Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Provincial Grant Allocations (NPC Annual Budget Envelope by Grant Type: Block Grant, PSDG, CBG, Other)
    Route::resource('grant-allocations', ProvincialGrantAllocationController::class)->names('grant-allocations');
    Route::post('grant-allocations/{year}/approve', [ProvincialGrantAllocationController::class, 'approve'])
        ->name('grant-allocations.approve');

    // 2026 Budget Votes & Excel Import
    Route::get('/budget-votes', [BudgetVoteController::class, 'index'])->name('budget-votes.index');
    Route::post('/budget-votes', [BudgetVoteController::class, 'store'])->name('budget-votes.store');
    Route::delete('/budget-votes/{vote}', [BudgetVoteController::class, 'destroy'])->name('budget-votes.destroy');
    Route::get('/budget-votes/import', [BudgetVoteController::class, 'importView'])->name('budget-votes.import');
    Route::post('/budget-votes/import', [BudgetVoteController::class, 'importProcess'])->name('budget-votes.import.process');
    Route::post('/financial-years/{year}/activate', [BudgetVoteController::class, 'activateYear'])->name('financial-years.activate');
    Route::post('/budget-votes/supplementary', [BudgetVoteController::class, 'storeSupplementary'])->name('budget-votes.supplementary.store');
    Route::post('/budget-votes/virement', [BudgetVoteController::class, 'storeVirement'])->name('budget-votes.virement.store');

    // Budget Classification Masters (Programmes, Projects, Sub-Projects) - Super Admin Only
    Route::get('/budget-classifications', [BudgetClassificationController::class, 'index'])->name('budget-classifications.index');
    Route::post('/budget-classifications/programmes', [BudgetClassificationController::class, 'storeProgramme'])->name('budget-classifications.programmes.store');
    Route::put('/budget-classifications/programmes/{programme}', [BudgetClassificationController::class, 'updateProgramme'])->name('budget-classifications.programmes.update');
    Route::delete('/budget-classifications/programmes/{programme}', [BudgetClassificationController::class, 'destroyProgramme'])->name('budget-classifications.programmes.destroy');
    Route::post('/budget-classifications/projects', [BudgetClassificationController::class, 'storeProject'])->name('budget-classifications.projects.store');
    Route::put('/budget-classifications/projects/{project}', [BudgetClassificationController::class, 'updateProject'])->name('budget-classifications.projects.update');
    Route::delete('/budget-classifications/projects/{project}', [BudgetClassificationController::class, 'destroyProject'])->name('budget-classifications.projects.destroy');
    Route::post('/budget-classifications/sub-projects', [BudgetClassificationController::class, 'storeSubProject'])->name('budget-classifications.sub-projects.store');
    Route::put('/budget-classifications/sub-projects/{subProject}', [BudgetClassificationController::class, 'updateSubProject'])->name('budget-classifications.sub-projects.update');
    Route::delete('/budget-classifications/sub-projects/{subProject}', [BudgetClassificationController::class, 'destroySubProject'])->name('budget-classifications.sub-projects.destroy');
    Route::post('/budget-classifications/object-codes', [BudgetClassificationController::class, 'storeObjectCode'])->name('budget-classifications.object-codes.store');
    Route::put('/budget-classifications/object-codes/{objectCode}', [BudgetClassificationController::class, 'updateObjectCode'])->name('budget-classifications.object-codes.update');
    Route::delete('/budget-classifications/object-codes/{objectCode}', [BudgetClassificationController::class, 'destroyObjectCode'])->name('budget-classifications.object-codes.destroy');

    // Sub-Projects Master (Legacy route redirects to Tab 3)
    Route::get('/sub-projects', [SubProjectController::class, 'index'])->name('sub-projects.index');
    Route::post('/sub-projects', [BudgetClassificationController::class, 'storeSubProject'])->name('sub-projects.store');
    Route::put('/sub-projects/{subProject}', [BudgetClassificationController::class, 'updateSubProject'])->name('sub-projects.update');

    // Budget Allocations (Departmental Vote & Head Allocations)
    Route::resource('budget-allocations', BudgetAllocationController::class)->names('budget-allocations');
    Route::post('budget-allocations/{budget_allocation}/submit', [BudgetAllocationController::class, 'submit'])
        ->name('budget-allocations.submit');
    Route::post('budget-allocations/{budget_allocation}/approve', [BudgetAllocationController::class, 'approve'])
        ->name('budget-allocations.approve');
    Route::post('budget-allocations/{budget_allocation}/reject', [BudgetAllocationController::class, 'reject'])
        ->name('budget-allocations.reject');

    // Supplementary Allocations
    Route::resource('supplementary-allocations', SupplementaryAllocationController::class)->names('supplementary-allocations');
    Route::post('supplementary-allocations/{supplementary_allocation}/submit', [SupplementaryAllocationController::class, 'submit'])
        ->name('supplementary-allocations.submit');
    Route::post('supplementary-allocations/{supplementary_allocation}/approve', [SupplementaryAllocationController::class, 'approve'])
        ->name('supplementary-allocations.approve');
    Route::post('supplementary-allocations/{supplementary_allocation}/reject', [SupplementaryAllocationController::class, 'reject'])
        ->name('supplementary-allocations.reject');

    // Allocation Distributions
    Route::resource('allocation-distributions', AllocationDistributionController::class)->names('allocation-distributions');
    Route::post('allocation-distributions/{allocation_distribution}/submit', [AllocationDistributionController::class, 'submit'])
        ->name('allocation-distributions.submit');
    Route::post('allocation-distributions/{allocation_distribution}/approve', [AllocationDistributionController::class, 'approve'])
        ->name('allocation-distributions.approve');
    Route::post('allocation-distributions/{allocation_distribution}/reject', [AllocationDistributionController::class, 'reject'])
        ->name('allocation-distributions.reject');

    // Allocation Revisions
    Route::resource('allocation-revisions', AllocationRevisionController::class)->names('allocation-revisions');

    // Institutions Management & Registration
    Route::resource('institutions', InstitutionController::class)->names('institutions');

    // Imprest Management Module (6-Stage Workflow: Request -> Certify -> Verify -> Approve to Release List -> Cheque Submit -> Release Approve)
    Route::get('imprests/api/availability', [InstitutionImprestRequestController::class, 'apiAvailability'])
        ->name('imprests.api.availability');
    Route::get('imprests/api/item-availability', [InstitutionImprestRequestController::class, 'apiItemAvailability'])
        ->name('imprests.api.item-availability');
    Route::get('imprests/ready-to-release', [InstitutionImprestRequestController::class, 'readyToRelease'])
        ->name('imprests.ready-to-release');
    Route::post('imprests/ready-to-release/submit', [InstitutionImprestRequestController::class, 'submitReleaseForApproval'])
        ->name('imprests.release.submit');
    Route::post('imprests/ready-to-release/approve-batch', [InstitutionImprestRequestController::class, 'approveReleaseBatch'])
        ->name('imprests.release.approve-batch');
    Route::get('imprests/received', [InstitutionImprestRequestController::class, 'receivedImprests'])
        ->name('imprests.received');
    Route::post('imprests/received/acknowledge-batch', [InstitutionImprestRequestController::class, 'acknowledgeReceiptBatch'])
        ->name('imprests.acknowledge-receipt-batch');
    Route::resource('imprests', InstitutionImprestRequestController::class)->names('imprests');
    Route::post('imprests/{imprest}/certify', [InstitutionImprestRequestController::class, 'certify'])
        ->name('imprests.certify');
    Route::post('imprests/{imprest}/verify', [InstitutionImprestRequestController::class, 'verify'])
        ->name('imprests.verify');
    Route::post('imprests/{imprest}/approve-for-release', [InstitutionImprestRequestController::class, 'approveForRelease'])
        ->name('imprests.approve-for-release');
    Route::post('imprests/{imprest}/approve-release', [InstitutionImprestRequestController::class, 'approveRelease'])
        ->name('imprests.approve-release');
    Route::post('imprests/{imprest}/return-release', [InstitutionImprestRequestController::class, 'returnReleaseToQueue'])
        ->name('imprests.return-release');
    Route::post('imprests/{imprest}/acknowledge-receipt', [InstitutionImprestRequestController::class, 'acknowledgeReceipt'])
        ->name('imprests.acknowledge-receipt');
    Route::post('imprests/{imprest}/issue', [InstitutionImprestRequestController::class, 'issue'])
        ->name('imprests.issue');
    Route::post('imprests/{imprest}/reject', [InstitutionImprestRequestController::class, 'reject'])
        ->name('imprests.reject');
    Route::get('imprests/{imprest}/print', [InstitutionImprestRequestController::class, 'printRequest'])
        ->name('imprests.print');
    Route::get('imprests/{imprest}/voucher', [InstitutionImprestRequestController::class, 'voucher'])
        ->name('imprests.voucher');

    // Received Imprest from TOD (National Treasury Operations Department) Module
    Route::get('tod-imprests/receipts/{receipt}/voucher', [TodImprestController::class, 'printReceiptVoucher'])
        ->name('tod-imprests.receipts.voucher');
    Route::resource('tod-imprests', TodImprestController::class)->names('tod-imprests');

    // TOD Imprest Types & Sub-Types Management (Admin)
    Route::get('tod-imprest-types/api/sub-types/{parentId}', [TodImprestTypeController::class, 'apiSubTypes'])
        ->name('tod-imprest-types.api.sub-types');
    Route::resource('tod-imprest-types', TodImprestTypeController::class)->names('tod-imprest-types');

    // Settings -> Imprest Types Configuration (Recurrent, Capital, Line Ministry)
    Route::get('settings/imprest-types', [\App\Http\Controllers\ImprestTypeSettingController::class, 'index'])
        ->name('settings.imprest-types.index');
    Route::post('settings/imprest-types', [\App\Http\Controllers\ImprestTypeSettingController::class, 'store'])
        ->name('settings.imprest-types.store');
    Route::put('settings/imprest-types/{imprestTypeSetting}', [\App\Http\Controllers\ImprestTypeSettingController::class, 'update'])
        ->name('settings.imprest-types.update');
    Route::delete('settings/imprest-types/{imprestTypeSetting}', [\App\Http\Controllers\ImprestTypeSettingController::class, 'destroy'])
        ->name('settings.imprest-types.destroy');

    // User Management Module (NPC-TMS)
    Route::patch('users/{user}/toggle-status', [\App\Http\Controllers\UserController::class, 'toggleStatus'])
        ->name('users.toggle-status');
    Route::post('users/{user}/reset-password', [\App\Http\Controllers\UserController::class, 'resetPassword'])
        ->name('users.reset-password');
    Route::resource('users', \App\Http\Controllers\UserController::class)->names('users');

    // Roles and Permissions Module (Super Admin Only)
    Route::get('roles-permissions', [\App\Http\Controllers\RolePermissionController::class, 'index'])
        ->name('roles-permissions.index');
    Route::get('roles/create', [\App\Http\Controllers\RolePermissionController::class, 'createRole'])
        ->name('roles.create');
    Route::post('roles', [\App\Http\Controllers\RolePermissionController::class, 'storeRole'])
        ->name('roles.store');
    Route::get('roles/{role}/edit', [\App\Http\Controllers\RolePermissionController::class, 'editRole'])
        ->name('roles.edit');
    Route::put('roles/{role}', [\App\Http\Controllers\RolePermissionController::class, 'updateRole'])
        ->name('roles.update');

    Route::get('permissions/create', [\App\Http\Controllers\RolePermissionController::class, 'createPermission'])
        ->name('permissions.create');
    Route::post('permissions', [\App\Http\Controllers\RolePermissionController::class, 'storePermission'])
        ->name('permissions.store');
    Route::get('permissions/{permission}/edit', [\App\Http\Controllers\RolePermissionController::class, 'editPermission'])
        ->name('permissions.edit');
    Route::put('permissions/{permission}', [\App\Http\Controllers\RolePermissionController::class, 'updatePermission'])
        ->name('permissions.update');
});

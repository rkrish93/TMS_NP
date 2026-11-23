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

    // Imprest Management Module (4-Step Workflow: Request -> Certify -> Check Availability -> Issue)
    Route::get('imprests/api/availability', [InstitutionImprestRequestController::class, 'apiAvailability'])
        ->name('imprests.api.availability');
    Route::resource('imprests', InstitutionImprestRequestController::class)->names('imprests');
    Route::post('imprests/{imprest}/certify', [InstitutionImprestRequestController::class, 'certify'])
        ->name('imprests.certify');
    Route::post('imprests/{imprest}/verify', [InstitutionImprestRequestController::class, 'verify'])
        ->name('imprests.verify');
    Route::post('imprests/{imprest}/issue', [InstitutionImprestRequestController::class, 'issue'])
        ->name('imprests.issue');
    Route::post('imprests/{imprest}/reject', [InstitutionImprestRequestController::class, 'reject'])
        ->name('imprests.reject');
    Route::get('imprests/{imprest}/voucher', [InstitutionImprestRequestController::class, 'voucher'])
        ->name('imprests.voucher');

    // Imprest from TOD (National Treasury Operations Department) Module
    Route::resource('tod-imprests', TodImprestController::class)->names('tod-imprests');
    Route::post('tod-imprests/{tod_imprest}/receipts', [TodImprestController::class, 'storeReceipt'])
        ->name('tod-imprests.receipts.store');
    Route::get('tod-imprests/receipts/{receipt}/voucher', [TodImprestController::class, 'printReceiptVoucher'])
        ->name('tod-imprests.receipts.voucher');

    // TOD Imprest Types & Sub-Types Management (Admin)
    Route::get('tod-imprest-types/api/sub-types/{parentId}', [TodImprestTypeController::class, 'apiSubTypes'])
        ->name('tod-imprest-types.api.sub-types');
    Route::resource('tod-imprest-types', TodImprestTypeController::class)->names('tod-imprest-types');

    // User Management Module (NPC-TMS)
    Route::patch('users/{user}/toggle-status', [\App\Http\Controllers\UserController::class, 'toggleStatus'])
        ->name('users.toggle-status');
    Route::post('users/{user}/reset-password', [\App\Http\Controllers\UserController::class, 'resetPassword'])
        ->name('users.reset-password');
    Route::resource('users', \App\Http\Controllers\UserController::class)->names('users');

    // Roles and Permissions Module (Super Admin Only)
    Route::get('roles-permissions', [\App\Http\Controllers\RolePermissionController::class, 'index'])
        ->name('roles-permissions.index');
});

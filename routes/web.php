<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BudgetAllocationController;
use App\Http\Controllers\SupplementaryAllocationController;
use App\Http\Controllers\AllocationDistributionController;
use App\Http\Controllers\AllocationRevisionController;
use App\Http\Controllers\InstitutionController;

/*
|--------------------------------------------------------------------------
| Web Routes - NPC Treasury Management System (NPC-TMS)
|--------------------------------------------------------------------------
*/

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/quick-login/{role}', [AuthController::class, 'quickLogin'])->name('quick-login');

// Protected Routes
Route::middleware(['auth'])->group(function () {
    // Default Root & Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Budget Allocations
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
});

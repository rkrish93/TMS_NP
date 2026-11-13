<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\BudgetAllocationController;
use App\Http\Controllers\SupplementaryAllocationController;
use App\Http\Controllers\AllocationDistributionController;
use App\Http\Controllers\AllocationRevisionController;

// All budget related routes require authentication
Route::middleware(['auth'])->group(function () {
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

    // Allocation Revisions (no workflow actions – created and possibly edited in draft)
    Route::resource('allocation-revisions', AllocationRevisionController::class)->names('allocation-revisions');
});

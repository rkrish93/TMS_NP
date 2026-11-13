<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialHead extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'description',
    ];

    public function budgetAllocations()
    {
        return $this->hasMany(BudgetAllocation::class);
    }

    public function supplementaryAllocations()
    {
        return $this->hasMany(SupplementaryAllocation::class);
    }

    public function allocationDistributions()
    {
        return $this->hasMany(AllocationDistribution::class);
    }

    public function imprestRequests()
    {
        return $this->hasMany(ImprestRequest::class);
    }

    public function institutionImprestRequests()
    {
        return $this->hasMany(InstitutionImprestRequest::class);
    }
}
?>

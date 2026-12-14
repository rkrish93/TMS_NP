<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialHead extends Model
{
    use HasFactory;

    protected $table = 'object_code';

    protected $fillable = [
        'code',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getCategoryAttribute(): string
    {
        return (is_numeric($this->code) && (int)$this->code >= 2000) ? 'Capital' : 'Recurrent';
    }

    public function votes()
    {
        return $this->hasMany(Vote::class, 'object_code', 'code');
    }

    public function budgetAllocations()
    {
        return $this->hasMany(BudgetAllocation::class, 'financial_head_id');
    }

    public function supplementaryAllocations()
    {
        return $this->hasMany(SupplementaryAllocation::class, 'financial_head_id');
    }

    public function allocationDistributions()
    {
        return $this->hasMany(AllocationDistribution::class, 'financial_head_id');
    }

    public function imprestRequests()
    {
        return $this->hasMany(ImprestRequest::class, 'financial_head_id');
    }

    public function institutionImprestRequests()
    {
        return $this->hasMany(InstitutionImprestRequest::class, 'financial_head_id');
    }
}
?>

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'description',
        'is_active',
        'head_no',
        'programme',
        'project',
        'sub_project',
        'sub_project_id',
        'object_code',
        'sub_object',
        'funding',
        'vote_type',
        'institution_id',
        'initial_budget_2026',
        'budget_q1',
        'budget_q2',
        'budget_q3',
        'budget_q4',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'initial_budget_2026' => 'decimal:2',
        'budget_q1' => 'decimal:2',
        'budget_q2' => 'decimal:2',
        'budget_q3' => 'decimal:2',
        'budget_q4' => 'decimal:2',
    ];

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public function institutions()
    {
        return $this->belongsToMany(Institution::class, 'institution_vote')->withTimestamps();
    }

    public function subProject()
    {
        return $this->belongsTo(SubProject::class);
    }

    public function budgetAllocations()
    {
        return $this->hasMany(BudgetAllocation::class);
    }

    public function supplementaryAllocations()
    {
        return $this->hasMany(SupplementaryAllocation::class);
    }

    public function virements()
    {
        return $this->hasMany(Virement::class);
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

    /**
     * Get the formatted 7-segment vote code.
     */
    public function getFormattedCodeAttribute(): string
    {
        if ($this->head_no && $this->object_code) {
            return sprintf(
                '%03d-%02d-%02d-%03d-%04d-%03d/%s',
                (int)$this->head_no,
                (int)$this->programme,
                (int)$this->project,
                (int)$this->sub_project,
                (int)$this->object_code,
                (int)$this->sub_object,
                $this->funding ?: '11'
            );
        }
        return $this->number;
    }
}

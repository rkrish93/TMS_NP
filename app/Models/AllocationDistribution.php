<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AllocationDistribution extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'financial_year_id',
        'vote_id',
        'financial_head_id',
        'source_type',
        'source_allocation_id',
        'amount',
        'reference_no',
        'description',
        'remarks',
        'status',
        'created_by_user_id',
        'approved_by_user_id',
        'approved_at',
        'distributed_at',
    ];

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public function financialYear()
    {
        return $this->belongsTo(FinancialYear::class);
    }

    public function vote()
    {
        return $this->belongsTo(Vote::class);
    }

    public function financialHead()
    {
        return $this->belongsTo(FinancialHead::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function budgetAllocation()
    {
        return $this->belongsTo(BudgetAllocation::class, 'source_allocation_id');
    }

    public function supplementaryAllocation()
    {
        return $this->belongsTo(SupplementaryAllocation::class, 'source_allocation_id');
    }
}
?>

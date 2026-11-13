<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AllocationRevision extends Model
{
    use HasFactory;

    protected $fillable = [
        'budget_allocation_id',
        'revised_amount',
        'reason',
        'revised_at',
    ];

    public function budgetAllocation()
    {
        return $this->belongsTo(BudgetAllocation::class);
    }
}
?>

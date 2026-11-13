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
}
?>

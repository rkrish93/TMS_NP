<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplementaryAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'financial_year_id',
        'vote_id',
        'financial_head_id',
        'source', // treasury or ministry
        'ministry_id',
        'amount',
        'reference_no',
        'description',
        'remarks',
        'status',
        'created_by_user_id',
        'approved_by_user_id',
        'approved_at',
        'document_path',
        'received_at',
    ];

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

    public function ministry()
    {
        return $this->belongsTo(Ministry::class);
    }

    public function distributions()
    {
        return $this->hasMany(AllocationDistribution::class, 'source_allocation_id')->where('source_type', 'supplementary');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }
}
?>

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstitutionImprestRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'financial_year_id',
        'vote_id',
        'financial_head_id',
        'month',
        'requested_amount',
        'status',
        'reference_no',
        'submitted_at',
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

    public function distributions()
    {
        return $this->hasMany(InstitutionImprestDistribution::class);
    }
}
?>

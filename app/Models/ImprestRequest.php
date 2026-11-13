<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImprestRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'financial_year_id',
        'vote_id',
        'financial_head_id',
        'month',
        'requested_amount',
        'status',
        'reference_no',
        'submitted_at',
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

    public function receipts()
    {
        return $this->hasMany(ImprestReceipt::class);
    }
}
?>

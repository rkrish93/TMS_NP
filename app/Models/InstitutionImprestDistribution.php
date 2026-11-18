<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstitutionImprestDistribution extends Model
{
    use HasFactory;

    protected $table = 'institution_imprest_distributions';

    protected $fillable = [
        'institution_imprest_request_id',
        'released_amount',
        'payment_reference',
        'payment_method',
        'bank_name',
        'account_number',
        'released_at',
        'issued_by_user_id',
        'remarks',
    ];

    protected $casts = [
        'released_amount' => 'decimal:2',
        'released_at'     => 'date',
    ];

    public function imprestRequest()
    {
        return $this->belongsTo(InstitutionImprestRequest::class, 'institution_imprest_request_id');
    }

    public function issuedBy()
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }
}

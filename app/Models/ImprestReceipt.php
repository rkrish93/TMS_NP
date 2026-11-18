<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImprestReceipt extends Model
{
    use HasFactory;

    protected $table = 'imprest_receipts';

    protected $fillable = [
        'imprest_request_id',
        'received_amount',
        'reference_no',
        'received_at',
        'receipt_method',
        'bank_name',
        'account_number',
        'received_by_user_id',
        'remarks',
    ];

    protected $casts = [
        'received_amount' => 'decimal:2',
        'received_at'     => 'date',
    ];

    public function imprestRequest()
    {
        return $this->belongsTo(ImprestRequest::class, 'imprest_request_id');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }
}

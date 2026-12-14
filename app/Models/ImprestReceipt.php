<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImprestReceipt extends Model
{
    use HasFactory;

    protected $table = 'imprest_receipts';

    protected $fillable = [
        'financial_year_id',
        'imprest_request_id',
        'received_amount',
        'reference_no',
        'receipt_number',
        'imprest_type_id',
        'imprest_sub_type_id',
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

    public function financialYear()
    {
        return $this->belongsTo(FinancialYear::class, 'financial_year_id');
    }

    public function imprestRequest()
    {
        return $this->belongsTo(ImprestRequest::class, 'imprest_request_id');
    }

    public function imprestType()
    {
        return $this->belongsTo(TodImprestType::class, 'imprest_type_id');
    }

    public function imprestSubType()
    {
        return $this->belongsTo(TodImprestType::class, 'imprest_sub_type_id');
    }

    public function items()
    {
        return $this->hasMany(ImprestReceiptItem::class, 'imprest_receipt_id')->orderBy('id');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }
}

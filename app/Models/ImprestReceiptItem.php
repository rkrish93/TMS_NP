<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImprestReceiptItem extends Model
{
    use HasFactory;

    protected $table = 'imprest_receipt_items';

    protected $fillable = [
        'imprest_receipt_id',
        'imprest_type_id',
        'imprest_sub_type_id',
        'amount',
        'remarks',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function imprestReceipt()
    {
        return $this->belongsTo(ImprestReceipt::class, 'imprest_receipt_id');
    }

    public function imprestType()
    {
        return $this->belongsTo(TodImprestType::class, 'imprest_type_id');
    }

    public function imprestSubType()
    {
        return $this->belongsTo(TodImprestType::class, 'imprest_sub_type_id');
    }
}

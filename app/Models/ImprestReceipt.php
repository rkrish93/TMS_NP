<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImprestReceipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'imprest_request_id',
        'received_amount',
        'reference_no',
        'received_at',
    ];

    public function imprestRequest()
    {
        return $this->belongsTo(ImprestRequest::class);
    }
}
?>

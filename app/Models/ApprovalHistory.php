<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovalHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'approver_user_id',
        'action',
        'comment',
        'acted_at',
    ];

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }
}
?>

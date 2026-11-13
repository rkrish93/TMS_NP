<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovalWorkflow extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'transaction_type',
        'step_order',
        'role_id',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
}
?>

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstitutionImprestRequestItem extends Model
{
    use HasFactory;

    protected $table = 'institution_imprest_request_items';

    protected $fillable = [
        'institution_imprest_request_id',
        'imprest_type_setting_id',
        'request_type',
        'sub_project_id',
        'object_code',
        'item_name',
        'available_balance',
        'requested_amount',
        'recommended_amount',
        'approved_amount',
        'remarks',
    ];

    protected $casts = [
        'available_balance'  => 'decimal:2',
        'requested_amount'   => 'decimal:2',
        'recommended_amount' => 'decimal:2',
        'approved_amount'    => 'decimal:2',
    ];

    public function imprestRequest()
    {
        return $this->belongsTo(InstitutionImprestRequest::class, 'institution_imprest_request_id');
    }

    public function setting()
    {
        return $this->belongsTo(ImprestTypeSetting::class, 'imprest_type_setting_id');
    }

    public function subProject()
    {
        return $this->belongsTo(SubProject::class, 'sub_project_id');
    }
}

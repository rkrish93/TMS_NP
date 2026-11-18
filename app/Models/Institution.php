<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Institution extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'finance_code',
        'address',
        'email',
        'phone_number',
        'bank_name',
        'bank_account_name',
        'account_number',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get primary finance or registration code.
     */
    public function getDisplayCodeAttribute(): string
    {
        return $this->finance_code ?: ($this->code ?? '');
    }

    public function allocationDistributions()
    {
        return $this->hasMany(AllocationDistribution::class);
    }

    public function institutionImprestRequests()
    {
        return $this->hasMany(InstitutionImprestRequest::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProvincialGrantAllocation extends Model
{
    use HasFactory;

    protected $table = 'provincial_grant_allocations';

    public const GRANT_BLOCK = 'BLOCK_GRANT';
    public const GRANT_PSDG  = 'PSDG';
    public const GRANT_CBG   = 'CBG';
    public const GRANT_OTHER = 'OTHER_APPROVED';

    protected $fillable = [
        'financial_year_id',
        'grant_type',
        'grant_name',
        'amount',
        'statute_reference',
        'circular_reference',
        'allocation_date',
        'description',
        'remarks',
        'status',
        'created_by_user_id',
        'approved_by_user_id',
        'approved_at',
    ];

    protected $casts = [
        'amount'          => 'float',
        'allocation_date' => 'date',
        'approved_at'     => 'datetime',
    ];

    /**
     * Standard Central Government Grant Types for Provincial Council.
     */
    public static function standardGrantTypes(): array
    {
        return [
            self::GRANT_BLOCK => [
                'code'           => self::GRANT_BLOCK,
                'name'           => 'Block Grant',
                'category'       => 'Recurrent',
                'description'    => 'Central Government allocation for recurrent operations, teachers and provincial staff salaries, ORE, utilities, and patient diets.',
                'default_amount' => 40000000000.00,
                'badge_class'    => 'bg-primary-subtle text-primary border border-primary-subtle',
            ],
            self::GRANT_PSDG => [
                'code'           => self::GRANT_PSDG,
                'name'           => 'Province Specific Development Grant (PSDG)',
                'category'       => 'Capital',
                'description'    => 'Finance Commission capital development grant for infrastructure, school halls, hospitals, agrarian centers, and rural roads.',
                'default_amount' => 5000000000.00,
                'badge_class'    => 'bg-success-subtle text-success border border-success-subtle',
            ],
            self::GRANT_CBG => [
                'code'           => self::GRANT_CBG,
                'name'           => 'Criteria Based Grant (CBG)',
                'category'       => 'Capital',
                'description'    => 'Capital grant disbursed based on provincial socio-economic deprivation, regional equity, and district priority criteria.',
                'default_amount' => 2000000000.00,
                'badge_class'    => 'bg-warning-subtle text-warning border border-warning-subtle',
            ],
            self::GRANT_OTHER => [
                'code'           => self::GRANT_OTHER,
                'name'           => 'Other Approved Grants',
                'category'       => 'Special Capital & Projects',
                'description'    => 'Other approved Central Government and Line Ministry special development grants and matching project interventions.',
                'default_amount' => 1000000000.00,
                'badge_class'    => 'bg-info-subtle text-info border border-info-subtle',
            ],
        ];
    }

    /**
     * Badge CSS class for the grant type.
     */
    public function getBadgeClassAttribute(): string
    {
        $types = self::standardGrantTypes();
        return $types[$this->grant_type]['badge_class'] ?? 'bg-secondary-subtle text-secondary border border-secondary-subtle';
    }

    /**
     * Category label (Recurrent vs Capital).
     */
    public function getCategoryAttribute(): string
    {
        $types = self::standardGrantTypes();
        return $types[$this->grant_type]['category'] ?? 'Provincial Grant';
    }

    /**
     * Formatted Currency string (LKR).
     */
    public function getFormattedAmountAttribute(): string
    {
        return 'LKR ' . number_format($this->amount, 2);
    }

    /* --------------------------------------------------------------------------
     | Scopes
     | -------------------------------------------------------------------------- */

    public function scopeByYear($query, int $financialYearId)
    {
        return $query->where('financial_year_id', $financialYearId);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /* --------------------------------------------------------------------------
     | Relationships
     | -------------------------------------------------------------------------- */

    public function financialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    /**
     * Vote-level budget allocations drawing from this grant type.
     */
    public function budgetAllocations(): HasMany
    {
        return $this->hasMany(BudgetAllocation::class, 'grant_type', 'grant_type')
                    ->whereColumn('financial_year_id', 'financial_year_id');
    }
}

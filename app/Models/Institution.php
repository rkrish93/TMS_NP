<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Institution extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'head_no',
        'vote_code',
        'code',
        'parent_id',
        'institution_type',
        'address',
        'email',
        'phone_number',
        'bank_name',
        'branch_name',
        'bank_account_name',
        'account_number',
        'hod_designation',
        'head_title',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Standard classification types for Northern Provincial Council institutions.
     */
    public static function institutionTypes(): array
    {
        return [
            'provincial_ministry'   => 'Provincial Ministry',
            'provincial_department' => 'Provincial Department',
            'cs_cluster'            => 'CS Cluster',
            'governor_cluster'      => 'Governor cluster',
        ];
    }

    /**
     * Authorized banking partners for Northern Provincial Council.
     */
    public static function bankList(): array
    {
        return [
            'Bank of Ceylon',
            "People's Bank",
        ];
    }

    // ─── Mutators & Accessors ────────────────────────────────────────────────────────

    /**
     * Setters for backwards-compatibility with legacy code/seeders.
     */
    public function setVoteCodeAttribute($value): void
    {
        $this->attributes['head_no'] = $value;
    }

    public function setCodeAttribute($value): void
    {
        if (empty($this->attributes['head_no'])) {
            $this->attributes['head_no'] = $value;
        }
    }

    public function setHeadTitleAttribute($value): void
    {
        $this->attributes['hod_designation'] = $value;
    }

    /**
     * Returns the Financial Head No (head_no).
     */
    public function getFinancialHeadNoAttribute(): string
    {
        return (string)($this->head_no ?? '');
    }

    /**
     * Backwards-compatible accessors for legacy code references.
     */
    public function getVoteCodeAttribute(): string
    {
        return (string)($this->head_no ?? '');
    }

    public function getCodeAttribute(): string
    {
        return (string)($this->head_no ?? '');
    }

    public function getFinanceCodeAttribute(): string
    {
        return (string)($this->head_no ?? '');
    }

    public function getDisplayCodeAttribute(): string
    {
        return (string)($this->head_no ?? '');
    }

    public function getHeadTitleAttribute(): string
    {
        return (string)($this->hod_designation ?? '');
    }

    public function getHeadFullAttribute(): string
    {
        return (string)($this->hod_designation ?: '-');
    }

    /**
     * Returns the Account Holder Name.
     */
    public function getAccountHolderNameAttribute(): string
    {
        return $this->bank_account_name ?? '';
    }

    /**
     * Returns the Postal Address.
     */
    public function getPostalAddressAttribute(): string
    {
        return $this->address ?? '';
    }

    /**
     * Badge CSS class for institution type display.
     */
    public function getTypeBadgeClassAttribute(): string
    {
        return match ($this->institution_type) {
            'provincial_ministry', 'ministry'     => 'bg-danger-subtle text-danger border border-danger-subtle',
            'provincial_department', 'department' => 'bg-success-subtle text-success border border-success-subtle',
            'cs_cluster', 'office'                => 'bg-primary-subtle text-primary border border-primary-subtle',
            'governor_cluster', 'secretariat', 'commission', 'council' => 'bg-warning-subtle text-warning border border-warning-subtle',
            default                               => 'bg-light text-dark border',
        };
    }

    /**
     * Label for institution type display.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->institution_type) {
            'provincial_ministry', 'ministry'     => 'Provincial Ministry',
            'provincial_department', 'department' => 'Provincial Department',
            'cs_cluster', 'office'                => 'CS Cluster',
            'governor_cluster', 'secretariat', 'commission', 'council' => 'Governor cluster',
            default                               => self::institutionTypes()[$this->institution_type] ?? 'Provincial Department',
        };
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    /**
     * Parent institution (ministry/secretariat this department belongs to).
     */
    public function parent()
    {
        return $this->belongsTo(Institution::class, 'parent_id');
    }

    /**
     * Child departments / offices under this institution.
     */
    public function children()
    {
        return $this->hasMany(Institution::class, 'parent_id')->orderBy('head_no');
    }

    public function votes()
    {
        return $this->belongsToMany(Vote::class, 'institution_vote')->withTimestamps();
    }

    public function directVotes()
    {
        return $this->hasMany(Vote::class);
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

    // ─── Scopes ───────────────────────────────────────────────────────────────

    /**
     * Only top-level institutions (no parent).
     */
    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Only departments (with a parent).
     */
    public function scopeDepartments(Builder $query): Builder
    {
        return $query->whereNotNull('parent_id');
    }

    /**
     * Order by official Head No numerically then alphabetically.
     */
    public function scopeByVoteCode(Builder $query): Builder
    {
        return $query->orderByRaw("CAST(REGEXP_REPLACE(head_no, '[^0-9]', '') AS UNSIGNED) ASC, head_no ASC");
    }

    public function scopeByHeadNo(Builder $query): Builder
    {
        return $query->orderByRaw("CAST(REGEXP_REPLACE(head_no, '[^0-9]', '') AS UNSIGNED) ASC, head_no ASC");
    }
}

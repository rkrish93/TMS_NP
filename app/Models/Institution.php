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
        'code',
        'finance_code',
        'vote_code',
        'parent_id',
        'institution_type',
        'address',
        'email',
        'phone_number',
        'bank_name',
        'bank_account_name',
        'account_number',
        'head_title',
        'head_name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * Returns the vote code (preferred) or Financial Head as display identifier.
     */
    public function getDisplayCodeAttribute(): string
    {
        return $this->vote_code ?: ($this->finance_code ?: ($this->code ?? ''));
    }

    /**
     * Full institution head string: "Title - Name" or just the title if no name.
     */
    public function getHeadFullAttribute(): string
    {
        if ($this->head_title && $this->head_name) {
            return $this->head_title . ' - ' . $this->head_name;
        }
        return $this->head_title ?: ($this->head_name ?: '-');
    }

    /**
     * Label for institution type display.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->institution_type) {
            'secretariat' => 'Secretariat',
            'commission'  => 'Commission',
            'ministry'    => 'Provincial Ministry',
            'department'  => 'Provincial Department',
            'office'      => 'Office',
            'council'     => 'Council',
            default       => ucfirst($this->institution_type ?? 'Department'),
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
        return $this->hasMany(Institution::class, 'parent_id')->orderBy('vote_code');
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
     * Order by official vote code numerically then alphabetically.
     */
    public function scopeByVoteCode(Builder $query): Builder
    {
        return $query->orderByRaw("CAST(REGEXP_REPLACE(vote_code, '[^0-9]', '') AS UNSIGNED) ASC, vote_code ASC");
    }
}

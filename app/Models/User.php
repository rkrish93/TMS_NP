<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'nic',
        'email',
        'mobile_number',
        'designation',
        'institution_id',
        'user_level',
        'is_active',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'is_active'         => 'boolean',
    ];

    // ─── Classification & Role Constants ─────────────────────────────────────

    public static function userLevels(): array
    {
        return [
            'npc_treasury'           => 'NPC Treasury',
            'provincial_institution' => 'Provincial Institution',
        ];
    }

    /**
     * Standard official designations for NPC-TMS users.
     */
    public static function designations(): array
    {
        return [
            'Chief Accountant',
            'Accountant',
            'Financial Assistant',
            'Development Officer',
            'Management Service Officer',
        ];
    }

    public static function standardRoles(): array
    {
        return [
            'Super Admin',
            'Treasury Admin',
            'Treasury User',
            'Institution Admin',
            'Institution User',
        ];
    }

    /**
     * Standard system roles filtered by User Level.
     * NPC Treasury: Treasury Admin, Treasury User
     * Provincial Institution: Institution Admin, Institution User
     */
    public static function rolesForUserLevel(string $userLevel): array
    {
        if ($userLevel === 'npc_treasury') {
            return [
                'Treasury Admin',
                'Treasury User',
            ];
        }

        if ($userLevel === 'provincial_institution') {
            return [
                'Institution Admin',
                'Institution User',
            ];
        }

        return self::standardRoles();
    }

    public static function roleRanks(): array
    {
        return [
            'Super Admin'               => 100,
            'Super Administrator'       => 100,
            'Treasury Admin'            => 80,
            'Treasury Administrator'    => 80,
            'Provincial Treasury Admin' => 80,
            'Approver'                  => 75,
            'Treasury User'             => 70,
            'Treasury Officer'          => 70,
            'Treasury Finance Officer'  => 70,
            'Budget Officer'            => 70,
            'Institution Admin'         => 60,
            'Institution Administrator' => 60,
            'Institution User'          => 40,
            'Institution Officer'       => 40,
            'Auditor'                   => 30,
            'Report Viewer'             => 20,
        ];
    }

    /**
     * List of roles an actor is authorized to assign.
     */
    public static function assignableRolesFor(?User $actor): array
    {
        if (!$actor) {
            return [];
        }

        if ($actor->isSuperAdmin()) {
            if (Schema::hasTable('roles')) {
                $dbRoles = \Spatie\Permission\Models\Role::orderBy('name')->pluck('name')->toArray();
                if (!empty($dbRoles)) {
                    $standard = array_values(array_intersect(self::standardRoles(), $dbRoles));
                    $custom = array_values(array_diff($dbRoles, $standard));
                    return array_merge($standard, $custom);
                }
            }
            return self::standardRoles();
        }

        if ($actor->isTreasuryAdmin()) {
            return [
                'Treasury Admin',
                'Treasury User',
                'Institution Admin',
                'Institution User',
            ];
        }

        if ($actor->isInstituteAdmin()) {
            return [
                'Institution Admin',
                'Institution User',
            ];
        }

        return [];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    // ─── Accessors & Helpers ──────────────────────────────────────────────────

    public function getUserLevelLabelAttribute(): string
    {
        return self::userLevels()[$this->user_level] ?? 'NPC Treasury';
    }

    public function getRoleNameAttribute(): string
    {
        return $this->roles->first()?->name ?? 'Government User';
    }

    public function getRoleRankAttribute(): int
    {
        $ranks = self::roleRanks();
        $userRank = 0;
        foreach ($this->roles as $role) {
            $r = $ranks[$role->name] ?? 10;
            if ($r > $userRank) {
                $userRank = $r;
            }
        }
        return $userRank ?: 10;
    }

    public function getRoleBadgeClassAttribute(): string
    {
        $role = $this->role_name;
        return match ($role) {
            'Super Admin', 'Super Administrator'        => 'bg-dark text-white border border-secondary',
            'Treasury Admin', 'Treasury Administrator', 'Provincial Treasury Admin' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'Treasury User', 'Treasury Officer', 'Treasury Finance Officer', 'Budget Officer' => 'bg-info-subtle text-info border border-info-subtle',
            'Institution Admin', 'Institution Administrator' => 'bg-warning-subtle text-dark border border-warning-subtle',
            'Institution User', 'Institution Officer'   => 'bg-success-subtle text-success border border-success-subtle',
            'Auditor'                                   => 'bg-purple-subtle text-purple border',
            'Report Viewer'                             => 'bg-secondary-subtle text-secondary border',
            default                                     => 'bg-light text-dark border',
        };
    }

    public function getUserLevelBadgeClassAttribute(): string
    {
        return $this->user_level === 'npc_treasury'
            ? 'bg-primary-subtle text-primary border border-primary-subtle'
            : 'bg-success-subtle text-success border border-success-subtle';
    }

    // ─── Role Check Methods ───────────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(['Super Admin', 'Super Administrator']);
    }

    public function isTreasuryAdmin(): bool
    {
        return $this->hasRole([
            'Super Admin',
            'Super Administrator',
            'Treasury Admin',
            'Treasury Administrator',
            'Provincial Treasury Admin',
            'Approver',
        ]);
    }

    public function isTreasuryUser(): bool
    {
        return $this->hasRole([
            'Super Admin',
            'Super Administrator',
            'Treasury Admin',
            'Treasury Administrator',
            'Treasury User',
            'Treasury Officer',
            'Treasury Finance Officer',
            'Budget Officer',
            'Provincial Treasury Admin',
            'Approver',
            'Auditor',
        ]) || $this->user_level === 'npc_treasury';
    }

    /**
     * Determine if user holds an authorized Central Treasury role.
     */
    public function isCentralTreasury(): bool
    {
        return $this->isTreasuryUser();
    }

    /**
     * Determine if user is strictly restricted to their assigned institution.
     */
    public function isRestrictedToInstitution(): bool
    {
        return !$this->isCentralTreasury() && !empty($this->institution_id);
    }

    public function isInstituteAdmin(): bool
    {
        return $this->hasRole([
            'Institution Admin',
            'Institution Administrator',
            'Super Admin',
            'Super Administrator',
            'Treasury Admin',
            'Treasury Administrator',
            'Provincial Treasury Admin',
        ]);
    }

    public function isInstituteUser(): bool
    {
        return $this->hasRole([
            'Institution User',
            'Institution Officer',
            'Institution Admin',
            'Institution Administrator',
            'Super Admin',
            'Super Administrator',
            'Treasury Admin',
            'Treasury Administrator',
            'Provincial Treasury Admin',
        ]);
    }

    /**
     * Strictly determine if this user is a Provincial Institution User (Stage 1)
     * authorized to create and submit Imprest Requests.
     */
    public function canRequestImprest(): bool
    {
        return $this->hasRole(['Institution User', 'Institution Officer'])
            && !empty($this->institution_id)
            && !$this->hasRole([
                'Super Admin',
                'Super Administrator',
                'Treasury Admin',
                'Treasury Administrator',
                'Treasury User',
                'Treasury Officer',
                'Treasury Finance Officer',
                'Budget Officer',
                'Provincial Treasury Admin',
                'Approver',
                'Auditor',
                'Institution Admin',
                'Institution Administrator',
            ]);
    }

    /**
     * Strictly determine if this user is a Provincial Institution Admin (Stage 2)
     * authorized to certify Imprest Requests and forward them to Treasury.
     */
    public function canCertifyImprest(): bool
    {
        return $this->hasRole(['Institution Admin', 'Institution Administrator'])
            && !empty($this->institution_id)
            && !$this->hasRole([
                'Super Admin',
                'Super Administrator',
                'Treasury Admin',
                'Treasury Administrator',
                'Treasury User',
                'Treasury Officer',
                'Treasury Finance Officer',
                'Budget Officer',
                'Provincial Treasury Admin',
                'Approver',
                'Auditor',
            ]);
    }

    /**
     * Strictly determine if this user is a Treasury User (Stage 3)
     * authorized to check availability, adjust recommended amounts, and verify Imprest Requests.
     */
    public function canVerifyImprest(): bool
    {
        return $this->hasRole([
                'Treasury User',
                'Treasury Officer',
                'Treasury Finance Officer',
                'Budget Officer',
            ])
            && !$this->hasRole([
                'Super Admin',
                'Super Administrator',
                'Treasury Admin',
                'Treasury Administrator',
                'Provincial Treasury Admin',
                'Approver',
                'Institution Admin',
                'Institution Administrator',
                'Institution User',
                'Institution Officer',
            ]);
    }

    public function isAuditor(): bool
    {
        return $this->hasRole(['Auditor']);
    }

    public function isReportViewer(): bool
    {
        return $this->hasRole(['Report Viewer']);
    }

    /**
     * Check whether this user can access a specific sidebar menu / module permission.
     * Super Administrators always have full menu access; all other roles are governed strictly by Spatie permissions.
     */
    public function canAccessMenu(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->can($permission);
    }

    // ─── Financial Transaction Check (Requirement 12) ─────────────────────────

    /**
     * Check whether this user is referenced in financial transactions or official audit trails.
     */
    public function hasFinancialHistory(): bool
    {
        // 1. Institution Imprest Requests (requester, certifier, verifier, approver)
        if (Schema::hasTable('institution_imprest_requests')) {
            $hasImprest = InstitutionImprestRequest::where('created_by_user_id', $this->id)
                ->orWhere('certified_by_user_id', $this->id)
                ->orWhere('verified_by_user_id', $this->id)
                ->orWhere('approved_by_user_id', $this->id)
                ->exists();
            if ($hasImprest) {
                return true;
            }
        }

        // 2. Approval History
        if (Schema::hasTable('approval_history')) {
            $col = Schema::hasColumn('approval_history', 'approver_user_id') ? 'approver_user_id' : 'user_id';
            if (ApprovalHistory::where($col, $this->id)->exists()) {
                return true;
            }
        }

        // 3. Allocation Distributions
        if (Schema::hasTable('allocation_distributions') && Schema::hasColumn('allocation_distributions', 'created_by_user_id')) {
            if (AllocationDistribution::where('created_by_user_id', $this->id)->exists()) {
                return true;
            }
        }

        // 4. Audit Log trails
        if (Schema::hasTable('audit_logs')) {
            if (AuditLog::where('user_id', $this->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForInstitution($query, $institutionId)
    {
        return $query->where('institution_id', $institutionId);
    }
}

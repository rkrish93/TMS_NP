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

    public static function standardRoles(): array
    {
        return [
            'Super Administrator',
            'Treasury Administrator',
            'Treasury Officer',
            'Treasury Finance Officer',
            'Institution Administrator',
            'Institution Officer',
            'Auditor',
            'Report Viewer',
        ];
    }

    /**
     * Standard system roles filtered by User Level.
     * NPC Treasury: Treasury Administrator, Treasury Officer
     * Provincial Institution: Institution Administrator, Institution Officer
     */
    public static function rolesForUserLevel(string $userLevel): array
    {
        if ($userLevel === 'npc_treasury') {
            return [
                'Treasury Administrator',
                'Treasury Officer',
            ];
        }

        if ($userLevel === 'provincial_institution') {
            return [
                'Institution Administrator',
                'Institution Officer',
            ];
        }

        return self::standardRoles();
    }

    public static function roleRanks(): array
    {
        return [
            'Super Administrator'       => 100,
            'Super Admin'               => 100,
            'Treasury Administrator'    => 80,
            'Provincial Treasury Admin' => 80,
            'Approver'                  => 75,
            'Treasury Officer'          => 70,
            'Treasury Finance Officer'  => 70,
            'Budget Officer'            => 70,
            'Treasury User'             => 70,
            'Institution Administrator' => 60,
            'Institution Admin'         => 60,
            'Institution Officer'       => 40,
            'Institution User'          => 40,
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
            return self::standardRoles();
        }

        if ($actor->isTreasuryAdmin()) {
            return [
                'Treasury Administrator',
                'Treasury Officer',
                'Treasury Finance Officer',
                'Institution Administrator',
                'Institution Officer',
                'Auditor',
                'Report Viewer',
            ];
        }

        if ($actor->isInstituteAdmin()) {
            return [
                'Institution Administrator',
                'Institution Officer',
                'Report Viewer',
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
            'Super Administrator', 'Super Admin'        => 'bg-dark text-white border border-secondary',
            'Treasury Administrator', 'Provincial Treasury Admin' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'Treasury Officer', 'Treasury Finance Officer', 'Budget Officer' => 'bg-info-subtle text-info border border-info-subtle',
            'Institution Administrator', 'Institution Admin' => 'bg-warning-subtle text-dark border border-warning-subtle',
            'Institution Officer', 'Institution User'   => 'bg-success-subtle text-success border border-success-subtle',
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
        return $this->hasRole(['Super Administrator', 'Super Admin']);
    }

    public function isTreasuryAdmin(): bool
    {
        return $this->hasRole([
            'Super Administrator',
            'Super Admin',
            'Treasury Administrator',
            'Provincial Treasury Admin',
            'Approver',
        ]);
    }

    public function isTreasuryUser(): bool
    {
        return $this->hasRole([
            'Super Administrator',
            'Super Admin',
            'Treasury Administrator',
            'Treasury Officer',
            'Treasury Finance Officer',
            'Budget Officer',
            'Treasury User',
            'Provincial Treasury Admin',
            'Approver',
            'Auditor',
        ]) || $this->user_level === 'npc_treasury';
    }

    public function isInstituteAdmin(): bool
    {
        return $this->hasRole([
            'Institution Administrator',
            'Institution Admin',
            'Super Administrator',
            'Treasury Administrator',
            'Provincial Treasury Admin',
        ]);
    }

    public function isInstituteUser(): bool
    {
        return $this->hasRole([
            'Institution Officer',
            'Institution User',
            'Institution Administrator',
            'Institution Admin',
            'Super Administrator',
            'Treasury Administrator',
            'Provincial Treasury Admin',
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

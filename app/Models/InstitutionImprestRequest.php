<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstitutionImprestRequest extends Model
{
    use HasFactory;

    protected $table = 'institution_imprest_requests';

    protected $fillable = [
        'institution_id',
        'financial_year_id',
        'vote_id',
        'financial_head_id',
        'request_type',
        'month',
        'requested_amount',
        'description',
        'status',
        'reference_no',
        'submitted_at',
        'created_by_user_id',
        'certified_by_user_id',
        'certified_at',
        'certifier_remarks',
        'verified_by_user_id',
        'verified_at',
        'available_balance_at_verification',
        'recommended_amount',
        'approved_amount',
        'verifier_remarks',
        'approved_by_user_id',
        'approved_at',
        'admin_remarks',
        'release_cheque_number',
        'release_cheque_date',
        'release_submitted_by_user_id',
        'release_submitted_at',
        'release_remarks',
        'release_approved_by_user_id',
        'release_approved_at',
        'receipt_number',
        'received_date',
        'received_by_user_id',
        'received_at',
        'receipt_remarks',
        'rejected_by_user_id',
        'rejected_at',
        'rejection_reason',
    ];

    protected $casts = [
        'requested_amount'                  => 'decimal:2',
        'available_balance_at_verification' => 'decimal:2',
        'recommended_amount'                => 'decimal:2',
        'approved_amount'                   => 'decimal:2',
        'month'                             => 'integer',
        'submitted_at'                      => 'date',
        'certified_at'                      => 'datetime',
        'verified_at'                       => 'datetime',
        'approved_at'                       => 'datetime',
        'release_cheque_date'               => 'date',
        'release_submitted_at'              => 'datetime',
        'release_approved_at'               => 'datetime',
        'received_date'                     => 'date',
        'received_at'                       => 'datetime',
        'rejected_at'                       => 'datetime',
    ];

    // Status Constants
    public const STATUS_SUBMITTED                = 'submitted';                // Step 1: Requested by Institute User
    public const STATUS_CERTIFIED                = 'certified';                // Step 2: Certified by Institute Admin -> Forwarded to Treasury
    public const STATUS_VERIFIED                 = 'verified';                 // Step 3: Verified by Treasury User (Availability checked) -> Forwarded to Treasury Admin
    public const STATUS_READY_TO_RELEASE         = 'ready_to_release';         // Step 4: Approved with adjustment by Treasury Admin -> Added to Ready to Release List
    public const STATUS_PENDING_RELEASE_APPROVAL = 'pending_release_approval'; // Step 5: Cheque No & Date entered by Treasury User -> Forwarded to Treasury Admin
    public const STATUS_RELEASED                 = 'released';                 // Step 6: Release Approved by Treasury Admin -> Pending Institute User Receipt Entry
    public const STATUS_ISSUED                   = 'issued';                   // Step 7: Receipt No & Received Date entered by Institute User -> Credited to Institute Received Imprest
    public const STATUS_REJECTED                 = 'rejected';

    /* Relationships */
    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public function financialYear()
    {
        return $this->belongsTo(FinancialYear::class);
    }

    public function vote()
    {
        return $this->belongsTo(Vote::class);
    }

    public function financialHead()
    {
        return $this->belongsTo(FinancialHead::class);
    }

    public function distributions()
    {
        return $this->hasMany(InstitutionImprestDistribution::class, 'institution_imprest_request_id');
    }

    public function items()
    {
        return $this->hasMany(InstitutionImprestRequestItem::class, 'institution_imprest_request_id')->orderBy('id');
    }

    public function getRequestTypeLabelAttribute(): string
    {
        return match ($this->request_type) {
            'recurrent'     => 'Recurrent',
            'capital'       => 'Capital',
            'line_ministry' => 'Line Ministry',
            default         => $this->request_type ? ucfirst($this->request_type) : 'Standard',
        };
    }

    public function getRequestTypeBadgeClassAttribute(): string
    {
        return match ($this->request_type) {
            'recurrent'     => 'bg-primary-subtle text-primary border border-primary-subtle',
            'capital'       => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'line_ministry' => 'bg-info-subtle text-info border border-info-subtle',
            default         => 'bg-light text-secondary border',
        };
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function certifiedBy()
    {
        return $this->belongsTo(User::class, 'certified_by_user_id');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function releaseSubmittedBy()
    {
        return $this->belongsTo(User::class, 'release_submitted_by_user_id');
    }

    public function releaseApprovedBy()
    {
        return $this->belongsTo(User::class, 'release_approved_by_user_id');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

    public function rejectedBy()
    {
        return $this->belongsTo(User::class, 'rejected_by_user_id');
    }

    /* Helper Status Accessors */
    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED || $this->status === 'pending';
    }

    public function isCertified(): bool
    {
        return $this->status === self::STATUS_CERTIFIED;
    }

    public function isCertifiedOrBeyond(): bool
    {
        return in_array($this->status, [
            self::STATUS_CERTIFIED,
            self::STATUS_VERIFIED,
            self::STATUS_READY_TO_RELEASE,
            self::STATUS_PENDING_RELEASE_APPROVAL,
            self::STATUS_RELEASED,
            self::STATUS_ISSUED,
            'approved',
        ], true);
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }

    public function isReadyToRelease(): bool
    {
        return $this->status === self::STATUS_READY_TO_RELEASE;
    }

    public function isPendingReleaseApproval(): bool
    {
        return $this->status === self::STATUS_PENDING_RELEASE_APPROVAL;
    }

    public function isReleasedPendingReceipt(): bool
    {
        return $this->status === self::STATUS_RELEASED;
    }

    public function isIssued(): bool
    {
        return $this->status === self::STATUS_ISSUED || $this->status === 'approved';
    }

    public function getEffectiveApprovedAmountAttribute(): float
    {
        if ($this->approved_amount !== null) {
            return (float) $this->approved_amount;
        }
        if ($this->recommended_amount !== null) {
            return (float) $this->recommended_amount;
        }
        return (float) $this->requested_amount;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function getMonthNameAttribute(): string
    {
        $months = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];

        return $months[$this->month] ?? "Month {$this->month}";
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_SUBMITTED, 'pending'        => 'Pending Institute Certification',
            self::STATUS_CERTIFIED                   => 'Certified (At Treasury)',
            self::STATUS_VERIFIED                    => 'Verified (Pending Admin Approval)',
            self::STATUS_READY_TO_RELEASE            => 'Ready to Release',
            self::STATUS_PENDING_RELEASE_APPROVAL    => 'Pending Release Approval',
            self::STATUS_RELEASED                    => 'Released (Pending Institute Receipt)',
            self::STATUS_ISSUED, 'approved'          => 'Received by Institute',
            self::STATUS_REJECTED                    => 'Rejected',
            default                                  => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_SUBMITTED, 'pending'        => 'bg-warning-subtle text-warning border border-warning-subtle',
            self::STATUS_CERTIFIED                   => 'bg-info-subtle text-info border border-info-subtle',
            self::STATUS_VERIFIED                    => 'bg-primary-subtle text-primary border border-primary-subtle',
            self::STATUS_READY_TO_RELEASE            => 'bg-indigo-subtle text-primary border border-primary',
            self::STATUS_PENDING_RELEASE_APPROVAL    => 'bg-warning-subtle text-dark border border-warning',
            self::STATUS_RELEASED                    => 'bg-info-subtle text-dark border border-info',
            self::STATUS_ISSUED, 'approved'          => 'bg-success-subtle text-success border border-success-subtle',
            self::STATUS_REJECTED                    => 'bg-danger-subtle text-danger border border-danger-subtle',
            default                                  => 'bg-secondary text-white',
        };
    }

    public function getTotalReleasedAmountAttribute(): float
    {
        return (float) $this->distributions()->sum('released_amount');
    }
}

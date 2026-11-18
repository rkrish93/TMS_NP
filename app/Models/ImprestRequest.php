<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImprestRequest extends Model
{
    use HasFactory;

    protected $table = 'imprest_requests';

    protected $fillable = [
        'financial_year_id',
        'vote_id',
        'financial_head_id',
        'imprest_type_id',
        'imprest_sub_type_id',
        'month',
        'requested_amount',
        'description',
        'status',
        'reference_no',
        'submitted_at',
        'created_by_user_id',
        'approved_by_user_id',
        'approved_at',
        'remarks',
    ];

    protected $casts = [
        'requested_amount' => 'decimal:2',
        'month'            => 'integer',
        'submitted_at'     => 'date',
        'approved_at'      => 'datetime',
    ];

    // Status Constants
    public const STATUS_PENDING   = 'pending';   // Requisition submitted to TOD, awaiting release
    public const STATUS_PARTIAL   = 'partial';   // Partially received from TOD
    public const STATUS_COMPLETED = 'approved';  // Fully received / satisfied by TOD
    public const STATUS_REJECTED  = 'rejected';  // Rejected by TOD

    /* Relationships */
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

    public function imprestType()
    {
        return $this->belongsTo(TodImprestType::class, 'imprest_type_id');
    }

    public function imprestSubType()
    {
        return $this->belongsTo(TodImprestType::class, 'imprest_sub_type_id');
    }

    public function receipts()
    {
        return $this->hasMany(ImprestReceipt::class, 'imprest_request_id')->orderBy('received_at', 'desc');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    /* Financial Computations */
    public function getTotalReceivedAmountAttribute(): float
    {
        return (float) $this->receipts->sum('received_amount');
    }

    public function getBalanceDueAttribute(): float
    {
        return max(0.0, (float) $this->requested_amount - $this->total_received_amount);
    }

    public function getFulfillmentPercentageAttribute(): float
    {
        if ((float) $this->requested_amount <= 0) {
            return 0.0;
        }

        return min(100.0, round(($this->total_received_amount / (float) $this->requested_amount) * 100, 1));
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
            self::STATUS_PENDING                => 'Pending TOD Release',
            self::STATUS_PARTIAL                => 'Partially Received',
            self::STATUS_COMPLETED, 'completed' => 'Fully Received from TOD',
            self::STATUS_REJECTED               => 'Rejected by TOD',
            default                             => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING                => 'bg-warning-subtle text-warning border border-warning-subtle',
            self::STATUS_PARTIAL                => 'bg-info-subtle text-info border border-info-subtle',
            self::STATUS_COMPLETED, 'completed' => 'bg-success-subtle text-success border border-success-subtle',
            self::STATUS_REJECTED               => 'bg-danger-subtle text-danger border border-danger-subtle',
            default                             => 'bg-secondary text-white',
        };
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPartial(): bool
    {
        return $this->status === self::STATUS_PARTIAL;
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, 'completed']);
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }
}

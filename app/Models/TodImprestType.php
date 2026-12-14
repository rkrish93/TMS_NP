<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class TodImprestType extends Model
{
    use HasFactory;

    protected $table = 'tod_imprest_types';

    protected $fillable = [
        'parent_id',
        'name',
        'code',
        'category',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'sort_order'  => 'integer',
        'parent_id'   => 'integer',
    ];

    public const CATEGORY_RECURRENT             = 'recurrent';
    public const CATEGORY_CAPITAL               = 'capital';
    public const CATEGORY_LINE_MINISTRY_CAPITAL = 'line_ministry_capital';
    public const CATEGORY_OTHER                 = 'other';

    /* Relationships */
    public function parent()
    {
        return $this->belongsTo(TodImprestType::class, 'parent_id');
    }

    public function subTypes()
    {
        return $this->hasMany(TodImprestType::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function children()
    {
        return $this->subTypes();
    }

    public function imprestRequests()
    {
        return $this->hasMany(ImprestRequest::class, 'imprest_type_id');
    }

    public function subTypeImprestRequests()
    {
        return $this->hasMany(ImprestRequest::class, 'imprest_sub_type_id');
    }

    public function imprestReceipts()
    {
        return $this->hasMany(ImprestReceipt::class, 'imprest_type_id');
    }

    public function subTypeImprestReceipts()
    {
        return $this->hasMany(ImprestReceipt::class, 'imprest_sub_type_id');
    }

    public function imprestReceiptItems()
    {
        return $this->hasMany(ImprestReceiptItem::class, 'imprest_type_id');
    }

    public function subTypeImprestReceiptItems()
    {
        return $this->hasMany(ImprestReceiptItem::class, 'imprest_sub_type_id');
    }

    /* Scopes */
    public function scopeMainTypes(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOnlySubTypes(Builder $query): Builder
    {
        return $query->whereNotNull('parent_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /* Helper Methods */
    public function isMainType(): bool
    {
        return is_null($this->parent_id);
    }

    public function isSubType(): bool
    {
        return !is_null($this->parent_id);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            self::CATEGORY_RECURRENT             => '1. Recurrent Imprest',
            self::CATEGORY_CAPITAL               => '2. Capital Imprest',
            self::CATEGORY_LINE_MINISTRY_CAPITAL => '3. Line Ministry Capital Imprest',
            default                              => ucfirst(str_replace('_', ' ', $this->category)),
        };
    }

    public function getCategoryBadgeClassAttribute(): string
    {
        return match ($this->category) {
            self::CATEGORY_RECURRENT             => 'bg-primary-subtle text-primary border border-primary-subtle',
            self::CATEGORY_CAPITAL               => 'bg-warning-subtle text-warning border border-warning-subtle',
            self::CATEGORY_LINE_MINISTRY_CAPITAL => 'bg-info-subtle text-info border border-info-subtle',
            default                              => 'bg-secondary-subtle text-secondary border',
        };
    }
}

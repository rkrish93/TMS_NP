<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImprestTypeSetting extends Model
{
    use HasFactory;

    protected $table = 'imprest_type_settings';

    public const CATEGORY_RECURRENT     = 'recurrent';
    public const CATEGORY_CAPITAL       = 'capital';
    public const CATEGORY_LINE_MINISTRY = 'line_ministry';

    protected $fillable = [
        'category',
        'sub_project_id',
        'object_code',
        'object_codes',
        'name',
        'description',
        'is_active',
        'created_by_user_id',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'object_codes' => 'array',
    ];

    public function subProject()
    {
        return $this->belongsTo(SubProject::class, 'sub_project_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function requestItems()
    {
        return $this->hasMany(InstitutionImprestRequestItem::class, 'imprest_type_setting_id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            self::CATEGORY_RECURRENT     => 'Recurrent',
            self::CATEGORY_CAPITAL       => 'Capital',
            self::CATEGORY_LINE_MINISTRY => 'Line Ministry',
            default                      => ucfirst($this->category),
        };
    }

    public function getCategoryBadgeClassAttribute(): string
    {
        return match ($this->category) {
            self::CATEGORY_RECURRENT     => 'bg-primary-subtle text-primary border border-primary-subtle',
            self::CATEGORY_CAPITAL       => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::CATEGORY_LINE_MINISTRY => 'bg-info-subtle text-info border border-info-subtle',
            default                      => 'bg-secondary-subtle text-secondary border',
        };
    }

    /**
     * Normalized array of object codes for this setting (supports multiple object codes e.g. ['1001', '1002', '1003']).
     */
    public function getObjectCodesListAttribute(): array
    {
        if (is_array($this->object_codes) && !empty($this->object_codes)) {
            return array_values(array_unique(array_filter(array_map('trim', $this->object_codes))));
        }

        if (!empty($this->object_code)) {
            return array_values(array_unique(array_filter(array_map('trim', explode(',', $this->object_code)))));
        }

        return [];
    }

    /**
     * Formatted dropdown display label.
     * For Recurrent: shows the Common Name (e.g. "PE - Personal Emoluments").
     */
    public function getDropdownLabelAttribute(): string
    {
        if ($this->category === self::CATEGORY_CAPITAL && $this->subProject) {
            $spCode = sprintf('%03d', (int) $this->subProject->code);
            return "[{$spCode}] {$this->name}";
        }

        return $this->name;
    }
}

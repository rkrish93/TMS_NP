<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Programme extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getFormattedCodeAttribute(): string
    {
        return is_numeric($this->code) ? sprintf('%02d', (int)$this->code) : (string)$this->code;
    }

    public function votes()
    {
        return $this->hasMany(Vote::class, 'programme', 'code');
    }
}

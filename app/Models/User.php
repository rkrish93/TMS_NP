<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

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
        'email',
        'password',
        'institution_id',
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
        'password' => 'hashed',
    ];

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public function isTreasuryAdmin(): bool
    {
        return $this->hasRole(['Provincial Treasury Admin', 'Approver']);
    }

    public function isTreasuryUser(): bool
    {
        return $this->hasRole(['Budget Officer', 'Treasury User', 'Provincial Treasury Admin', 'Approver']);
    }

    public function isInstituteAdmin(): bool
    {
        return $this->hasRole(['Institution Admin', 'Provincial Treasury Admin']);
    }

    public function isInstituteUser(): bool
    {
        return $this->hasRole(['Institution User', 'Institution Admin', 'Provincial Treasury Admin']);
    }
}

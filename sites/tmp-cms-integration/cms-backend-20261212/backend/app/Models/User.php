<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = ['role_id' => 2, 'is_active' => 1];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'province_code',
        'province_name',
        'commune_code',
        'commune_name',
        'address_line',
        'address_schema',
        'fb_id',
        'google_id',
        'avatar',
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
        'is_active' => 'boolean',
        'access_role_id' => 'integer',
        'password' => 'hashed',
    ];

    public function getDisplayAddressAttribute(): string
    {
        if ($this->address_schema === 'new_2_level') {
            return collect([
                $this->address_line,
                $this->commune_name,
                $this->province_name,
            ])->filter()->implode(', ');
        }

        return (string) ($this->address ?? '');
    }

    public function accessRole()
    {
        return $this->belongsTo(AdminAccessRole::class, 'access_role_id');
    }

    public function orders()
    {
        return $this->hasMany(SgoOrder::class);
    }
}

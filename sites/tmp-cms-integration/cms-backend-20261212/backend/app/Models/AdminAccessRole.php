<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAccessRole extends Model
{
    protected $fillable = ['name', 'description', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    public function users()
    {
        return $this->hasMany(User::class, 'access_role_id');
    }
}

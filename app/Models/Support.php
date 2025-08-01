<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class Support extends Authenticatable
{
    use HasApiTokens, Notifiable, HasRoles;

    protected $guard = 'support';
    protected $guard_name = 'support';
    protected $fillable = ['name', 'username', 'email', 'password', 'email_verified_at'];
    protected $hidden = ['password', 'remember_token'];
    
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
}

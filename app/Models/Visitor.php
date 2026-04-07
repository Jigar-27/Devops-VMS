<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class Visitor extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'mobile',
        'id_type',
        'id_number',
        'address',
        'age',
        'gender',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Qr extends Model
{
    use HasFactory;

    protected $fillable = [
        'qr_token',
        'expires_at',
    ];
}
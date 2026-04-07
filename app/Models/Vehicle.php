<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasFactory;

    protected $table = 'vehicles'; // Explicitly define table name

    protected $fillable = [
        'vehicle_type',
        'registration_number',
    ];
}
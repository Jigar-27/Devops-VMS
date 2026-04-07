<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VisitorProfile extends Model
{
    use HasFactory;

    protected $table = 'visitor_profiles'; // optional if table name follows convention

    protected $fillable = [
        'user_id',
        'address',
        'pincode',
        'gender',
        'age',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorPass extends Model
{
    protected $fillable = [
        'visit_id',
        'pass_number',
        'issued_at',
        'issued_by'
    ];

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

}
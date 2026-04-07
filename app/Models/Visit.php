<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Visit extends Model
{
    use HasFactory;

    protected $table = 'visits';

    protected $fillable = [
        'visitor_id',
        'official_id',
        'department_id',
        'visit_date',
        'purpose',
        'status',
        'qr_token',
        'photo',
        'approved_by',
        'pass_id',
        'checked_in_at',
        'department',
        'floor',
        'block',
        'building',
    ];

    protected $casts = [
        'visit_date' => 'date',
    ];

    public function visitor()
    {
        return $this->belongsTo(User::class, 'visitor_id');
    }

    public function official()
    {
        return $this->belongsTo(Official::class, 'official_id');
    }

    public function vehicle()
    {
        // This assumes 'vehicle_id' is the foreign key in the 'visits' table
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function qr()
    {
        return $this->belongsTo(\App\Models\Qr::class, 'qr_id');
    }

    public function visitorPass()
    {
        return $this->hasOne(VisitorPass::class, 'visit_id');
    }

    public function photo()
    {
        return $this->belongsTo(\App\Models\Photo::class, 'photo_id');
    }

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id');
    }
    public function department()
    {
        return $this->belongsTo(\App\Models\Department::class, 'department_id');
    }
    public function floor()
    {
        return $this->belongsTo(Floor::class);
    }
    public function block()
    {
        return $this->belongsTo(Block::class);
    }
    public function building()
    {
        return $this->belongsTo(Building::class);
    }
}

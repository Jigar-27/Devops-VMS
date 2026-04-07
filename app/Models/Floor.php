<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Floor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'block_id',
        'created_by',
        'updated_by',
    ];

    public function block()
    {
        return $this->belongsTo(Block::class);
    }

    public function departments()
    {
        return $this->belongsToMany(Department::class, 'department_floor');
    }
    protected static function booted()
    {
        static::creating(function ($floor) {
            $floor->created_by = auth()->id();
            $floor->updated_by = auth()->id();
        });

        static::updating(function ($floor) {
            $floor->updated_by = auth()->id();
        });
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

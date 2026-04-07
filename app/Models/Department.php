<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'created_by',
        'updated_by',
    ];
    
    public function floors()
    {
        return $this->belongsToMany(Floor::class, 'department_floor', 'department_id', 'floor_id');
    }

    protected static function booted()
    {
        static::creating(function ($department) {
            $department->created_by = auth()->id();
            $department->updated_by = auth()->id();
        });

        static::updating(function ($department) {
            $department->updated_by = auth()->id();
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

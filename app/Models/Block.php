<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Block extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'building_id',
        'created_by',
        'updated_by',
    ];

    public function floors()
    {
        return $this->hasMany(Floor::class);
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

    public function buildings()
    {
        return $this->belongsToMany(Building::class, 'block_building', 'block_id', 'building_id');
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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Official extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'designation',
        'email',
        'mobile_no',
        'department_id',
        'assistant_user_id',
        'created_by',
        'updated_by',
    ];

    public function assistant()
    {
        return $this->belongsTo(User::class, 'assistant_user_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    protected static function booted()
    {
        static::creating(function ($official) {
            $official->created_by = auth()->id();
            $official->updated_by = auth()->id();
        });

        static::updating(function ($official) {
            $official->updated_by = auth()->id();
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

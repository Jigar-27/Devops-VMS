<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// 🔥 CRITICAL: Must alias the Spatie model because your class is also named "Role"
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use HasFactory, SoftDeletes;

    // The guard_name is required when extending
    protected $guard_name = 'web';

    protected $fillable = ['name', 'guard_name'];

    public function scopeAssignable($query)
    {
        return $query
            ->whereNull('deleted_at')
            ->where('name', '!=', 'VISITOR');
    }
}
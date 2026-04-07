<?php

namespace App\Models;

use Spatie\Activitylog\Models\Activity;

class RoleActivityLog extends Activity
{
    protected $table = 'role_activity_logs';

    // 🔥 FIX: Must be 'public' because the parent class defines it as public
    public $guarded = []; 

    protected $casts = [
        'properties' => 'collection',
    ];
}
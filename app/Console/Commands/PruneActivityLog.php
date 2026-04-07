<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Activitylog\Models\Activity;
use Carbon\Carbon;

class PruneActivityLog extends Command
{
    protected $signature = 'activitylog:prune-priority';
    protected $description = 'Delete activity logs based on priority retention rules';

    public function handle()
    {
        Activity::where('priority', 'low')
            ->where('created_at', '<', Carbon::now()->subDays(30))
            ->delete();

        Activity::where('priority', 'medium')
            ->where('created_at', '<', Carbon::now()->subDays(90))
            ->delete();

        Activity::where('priority', 'high')
            ->where('created_at', '<', Carbon::now()->subYear())
            ->delete();

        $this->info('Activity logs pruned successfully.');
    }
}

<?php

namespace App\Services;

use Spatie\Activitylog\Models\Activity;
use Illuminate\Database\Eloquent\Model;

class LogService
{
    /**
     * @param string $action     'Created', 'Updated', 'Deleted', 'Restored'
     * @param Model  $model      The record being changed
     * @param array  $properties ['old' => ..., 'attributes' => ...]
     * @param string $priority   'low', 'medium', 'high', 'critical'
     */
    public static function log($action, Model $model, $properties = [], $priority = 'low')
    {
        // Auto-detect category: "App\Models\Official" -> "officials"
        $category = strtolower(class_basename($model)) . 's';

        $logger = activity()
            ->performedOn($model)
            ->withProperties($properties);

        $actor = auth()->user() ?? request()->user();
        if ($actor) {
            $logger->causedBy($actor);
        }

        $logger
            ->tap(function(Activity $activity) use ($category, $priority) {
                $activity->category = $category;
                $activity->priority = $priority;
            })
            ->log($category . ' ' . $action);
    }
}

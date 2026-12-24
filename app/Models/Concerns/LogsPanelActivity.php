<?php

namespace App\Models\Concerns;

use App\Support\PanelActivityLogger;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

trait LogsPanelActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(PanelActivityLogger::resolveLogName());
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->log_name = PanelActivityLogger::resolveLogName();
        $activity->description = PanelActivityLogger::describeModelEvent($this, $eventName);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\ActivityLog;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Actions\CleanActivityLogAction;
use Spatie\Activitylog\Exceptions\InvalidConfiguration;
use Spatie\Activitylog\Support\Config;

/**
 * Cleans only the logs that expire, listed in `activitylog.expiring_logs` (AU-11). Every
 * other log is kept for good, whatever `activitylog:clean` is asked: DOI events are the
 * chain of accountability for DOIs, which never go away.
 */
class CleanExpiredActivityLogAction extends CleanActivityLogAction
{
    /**
     * Spatie types the activity model as its Activity contract, which has no query
     * methods; the configured model must also be an Eloquent Model, as Config enforces.
     *
     * @throws InvalidConfiguration
     */
    protected function deleteOldActivities(string $cutOffDate, ?string $logName): int
    {
        /** @var list<string> $expiringLogs */
        $expiringLogs = config('activitylog.expiring_logs', []);

        $logNames = $logName === null
            ? $expiringLogs
            : array_values(array_intersect([$logName], $expiringLogs));

        if ($logNames === []) {
            return 0;
        }

        $activityModel = Config::activityModelInstance();

        if (! $activityModel instanceof Model) {
            throw InvalidConfiguration::modelIsNotValid($activityModel::class);
        }

        return $activityModel->newQuery()
            ->where('created_at', '<', $cutOffDate)
            ->whereIn('log_name', $logNames)
            ->delete();
    }
}

<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts;

use BlkDem\FilamentQueueMonitor\QueueMonitor\Contracts\QueueMonitorDriver;
use BlkDem\FilamentQueueMonitor\QueueMonitor\DTO\FailedJobInfo;

/**
 * Reads the queues once and says what is wrong with them. It keeps no state:
 * remembering what was already reported is AlertState's job.
 */
class QueueAlertChecker
{
    /**
     * How many recent failures are read to find the new ones. More than this
     * between two checks is reported as "at least" this many.
     */
    public const FAILED_SCAN_LIMIT = 100;

    public function __construct(protected QueueMonitorDriver $driver) {}

    /**
     * @return list<QueueAlert>
     */
    public function queueAlerts(): array
    {
        $alerts = [];

        foreach ($this->driver->getQueues() as $info) {
            $limits = AlertThresholds::forQueue($info->name);
            $wait = $info->oldestPendingWaitSeconds();

            if ($limits->maxWaitMinutes !== null && $wait !== null && $wait >= $limits->maxWaitMinutes * 60) {
                $alerts[] = new QueueAlert(QueueAlert::WAIT, $info->name, $wait, $limits->maxWaitMinutes * 60);
            }

            if ($limits->maxPending !== null && $info->pending >= $limits->maxPending) {
                $alerts[] = new QueueAlert(QueueAlert::BACKLOG, $info->name, $info->pending, $limits->maxPending);
            }
        }

        if ($this->enabled('stuck_jobs')) {
            $hours = max(1, (int) config('filament-queue-monitor.stuck_jobs.threshold_hours', 12));
            $stuck = $this->driver->stuckJobsCount($hours);

            if ($stuck > 0) {
                $alerts[] = new QueueAlert(QueueAlert::STUCK, null, $stuck, $hours);
            }
        }

        return $alerts;
    }

    /**
     * Failures newer than the marker. Every scanned record is compared rather
     * than stopping at the first one already seen, because records failed in
     * the same second come back in no particular order.
     *
     * @param  array{at: int, ids: list<string>}  $marker
     * @return array{alert: ?QueueAlert, marker: array{at: int, ids: list<string>}}
     */
    public function newFailures(array $marker): array
    {
        $jobs = [];
        $count = 0;
        $newMarker = $marker;

        foreach ($this->driver->failedJobs(self::FAILED_SCAN_LIMIT) as $failed) {
            if (! $failed instanceof FailedJobInfo) {
                continue;
            }

            $at = $failed->failedAt?->getTimestamp() ?? 0;
            $id = (string) ($failed->uuid ?? $failed->id ?? '');

            // Failures within the marker's own second are told apart by id,
            // or one landing just after a check would never be reported.
            if ($at < $marker['at'] || ($at === $marker['at'] && in_array($id, $marker['ids'], true))) {
                continue;
            }

            $count++;
            $name = $failed->resolveJobName() ?? 'unknown';
            $jobs[$name] = ($jobs[$name] ?? 0) + 1;

            if ($at > $newMarker['at']) {
                $newMarker = ['at' => $at, 'ids' => [$id]];
            } elseif ($at === $newMarker['at'] && ! in_array($id, $newMarker['ids'], true)) {
                $newMarker['ids'][] = $id;
            }
        }

        arsort($jobs);

        return [
            'alert' => $count > 0 ? new QueueAlert(QueueAlert::FAILED, null, $count, 0, $jobs) : null,
            'marker' => $newMarker,
        ];
    }

    /**
     * Where the failure scan starts on a first run: from the newest failure
     * already there, so a backlog of old ones is not announced as new.
     *
     * @return array{at: int, ids: list<string>}
     */
    public function currentFailureMarker(): array
    {
        $marker = ['at' => now()->getTimestamp(), 'ids' => []];

        foreach ($this->driver->failedJobs(self::FAILED_SCAN_LIMIT) as $failed) {
            if (! $failed instanceof FailedJobInfo || $failed->failedAt === null) {
                continue;
            }

            $at = $failed->failedAt->getTimestamp();
            $id = (string) ($failed->uuid ?? $failed->id ?? '');

            if ($at > $marker['at']) {
                $marker = ['at' => $at, 'ids' => [$id]];
            } elseif ($at === $marker['at']) {
                $marker['ids'][] = $id;
            }
        }

        return $marker;
    }

    public function enabled(string $check): bool
    {
        $value = config("filament-queue-monitor.alerts.{$check}", true);

        if (is_string($value)) {
            return ! in_array(strtolower(trim($value)), ['0', 'false', 'no', 'off', ''], true);
        }

        return (bool) $value;
    }
}

<?php

namespace BlkDem\FilamentQueueMonitor\Console;

use BlkDem\FilamentQueueMonitor\Notifications\QueueAlertNotification;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts\AlertState;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts\QueueAlert;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts\QueueAlertChecker;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Events\QueueAlertsRaised;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Events\QueueAlertsResolved;
use BlkDem\FilamentQueueMonitor\QueueMonitor\QueueMonitorManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'queue-monitor:check')]
class CheckCommand extends Command
{
    protected $signature = 'queue-monitor:check';

    protected $description = 'Check the queues against the alert thresholds and report problems';

    public function handle(QueueMonitorManager $manager, AlertState $state): int
    {
        if (! $this->switchedOn(config('filament-queue-monitor.enabled', true))) {
            $this->components->info('The queue monitor is disabled.');

            return static::SUCCESS;
        }

        $driver = $manager->driver();

        // The drivers keep the queue list for the length of a request. Under
        // schedule:work or a test, several checks share one process, and each
        // must see the queues as they are now.
        foreach (['forgetCachedQueues', 'forgetCachedFailedCounts'] as $forget) {
            if (method_exists($driver, $forget)) {
                $driver->{$forget}();
            }
        }

        $checker = new QueueAlertChecker($driver);
        $now = now()->getTimestamp();
        $cooldown = max(0, (int) config('filament-queue-monitor.alerts.cooldown_minutes', 30)) * 60;

        $current = [];

        foreach ($checker->queueAlerts() as $alert) {
            $current[$alert->key()] = $alert;
        }

        // Failures are read from where the last announcement left off, so
        // ones held back by the cooldown are still in the next mail.
        $failureMarker = null;

        if ($checker->enabled('failed_jobs')) {
            $marker = $state->failureMarker();

            if ($marker === null) {
                $state->setFailureMarker($checker->currentFailureMarker());
            } else {
                $found = $checker->newFailures($marker);

                if ($found['alert'] !== null) {
                    $current[$found['alert']->key()] = $found['alert'];
                    $failureMarker = $found['marker'];
                }
            }
        }

        $due = array_filter($current, function (QueueAlert $alert) use ($state, $now, $cooldown): bool {
            $last = $state->lastNotifiedAt($alert->key());

            return $last === null || $now - $last >= $cooldown;
        });

        $active = $state->active();
        $resolved = array_diff_key($active, $current);

        $this->report($current, $resolved);

        if ($due !== [] && $this->announce(array_values($due), false)) {
            foreach ($due as $key => $alert) {
                $state->markNotified($key, $now);
            }

            if ($failureMarker !== null && isset($due[QueueAlert::FAILED.':*'])) {
                $state->setFailureMarker($failureMarker);
            }

            event(new QueueAlertsRaised(array_values($due)));
        }

        if ($resolved !== []) {
            if ($this->switchedOn(config('filament-queue-monitor.alerts.notify_resolved', true))) {
                $this->announce(array_values($resolved), true);
            }

            event(new QueueAlertsResolved(array_values($resolved)));
        }

        // Only what has been announced can later be announced as over, and a
        // problem keeps the details of its latest check.
        $stillActive = [];

        foreach ($current as $key => $alert) {
            if ($alert->canResolve() && (isset($active[$key]) || isset($due[$key]))) {
                $stillActive[$key] = $alert;
            }
        }

        $state->setActive($stillActive);

        return static::SUCCESS;
    }

    /**
     * True when there was nothing to send or it went out. A failed send is
     * reported and returns false, so the problem is tried again next run
     * instead of being marked as told.
     *
     * @param  list<QueueAlert>  $alerts
     */
    protected function announce(array $alerts, bool $resolved): bool
    {
        $recipients = $this->recipients();

        if ($recipients === []) {
            return true;
        }

        try {
            Notification::route('mail', $recipients)
                ->notifyNow(new QueueAlertNotification($alerts, $resolved));

            return true;
        } catch (\Throwable $e) {
            report($e);
            $this->components->error('Could not send the alert: '.$e->getMessage());

            return false;
        }
    }

    /**
     * The fixed addresses from alerts.mail_to, plus those returned by the
     * alerts.recipients class, de-duplicated. A recipients class that fails is
     * reported and the fixed addresses are still used.
     *
     * @return list<string>
     */
    protected function recipients(): array
    {
        $to = config('filament-queue-monitor.alerts.mail_to');

        if (is_string($to)) {
            $to = explode(',', $to);
        }

        $addresses = (array) $to;

        $resolver = config('filament-queue-monitor.alerts.recipients');

        if (is_string($resolver) && trim($resolver) !== '') {
            try {
                $found = app(trim($resolver))();

                foreach (is_iterable($found) ? $found : [$found] as $address) {
                    $addresses[] = $address;
                }
            } catch (\Throwable $e) {
                report($e);
                $this->components->error('Could not resolve the alert recipients: '.$e->getMessage());
            }
        }

        $unique = [];

        foreach ($addresses as $address) {
            $address = trim((string) $address);

            if ($address !== '') {
                $unique[mb_strtolower($address)] ??= $address;
            }
        }

        return array_values($unique);
    }

    /**
     * @param  array<string, QueueAlert>  $current
     * @param  array<string, QueueAlert>  $resolved
     */
    protected function report(array $current, array $resolved): void
    {
        if ($current === [] && $resolved === []) {
            $this->components->info('No queue problems found.');

            return;
        }

        foreach ($current as $alert) {
            $this->components->warn($alert->describe());
        }

        foreach ($resolved as $alert) {
            $this->components->info($alert->describeResolved());
        }
    }

    protected function switchedOn(mixed $value): bool
    {
        if (is_string($value)) {
            return ! in_array(strtolower(trim($value)), ['0', 'false', 'no', 'off', ''], true);
        }

        return (bool) $value;
    }
}

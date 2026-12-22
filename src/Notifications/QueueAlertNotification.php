<?php

namespace BlkDem\FilamentQueueMonitor\Notifications;

use BlkDem\FilamentQueueMonitor\Filament\Pages\Dashboard;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts\QueueAlert;
use BlkDem\FilamentQueueMonitor\Support\Trans;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Deliberately not queued: it reports on the queues, so it must not wait in
 * one of them. The check command sends it with notifyNow().
 */
class QueueAlertNotification extends Notification
{
    /**
     * @param  list<QueueAlert>  $alerts
     */
    public function __construct(
        public readonly array $alerts,
        public readonly bool $resolved = false,
    ) {}

    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $app = (string) config('app.name', 'Laravel');

        $message = (new MailMessage())
            ->subject($this->resolved
                ? Trans::get('alerts.mail.subject_resolved', ['app' => $app])
                : Trans::get('alerts.mail.subject', ['app' => $app, 'count' => count($this->alerts)]))
            ->greeting($this->resolved
                ? Trans::get('alerts.mail.greeting_resolved')
                : Trans::get('alerts.mail.greeting'));

        if (! $this->resolved) {
            $message->error();
        }

        foreach ($this->alerts as $alert) {
            $message->line($this->resolved ? $alert->describeResolved() : $alert->describe());

            foreach ($this->resolved ? [] : $alert->jobs as $job => $count) {
                $message->line(Trans::get('alerts.lines.failed_job', ['job' => $job, 'count' => $count]));
            }
        }

        if (($url = $this->dashboardUrl()) !== null) {
            $message->action(Trans::get('alerts.mail.action'), $url);
        }

        return $message->salutation(' ');
    }

    /**
     * The panel may not be resolvable from the scheduler, and a mail without
     * a link is still worth sending.
     */
    protected function dashboardUrl(): ?string
    {
        $configured = config('filament-queue-monitor.alerts.url');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        try {
            return Dashboard::getUrl();
        } catch (\Throwable) {
            return null;
        }
    }
}

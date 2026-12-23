<?php

use BlkDem\FilamentQueueMonitor\Notifications\QueueAlertNotification;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts\AlertThresholds;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts\QueueAlert;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Events\QueueAlertsRaised;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Events\QueueAlertsResolved;
use BlkDem\FilamentQueueMonitor\Tests\Fixtures\Alerts\FailingRecipients;
use BlkDem\FilamentQueueMonitor\Tests\Fixtures\Alerts\StaticRecipients;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    Carbon::setTestNow('2026-03-02 10:00:00');
    Cache::flush();
    Notification::fake();

    config()->set('filament-queue-monitor.alerts.mail_to', 'ops@example.com, lead@example.com');
    config()->set('filament-queue-monitor.alerts.max_wait_minutes', 10);
    config()->set('filament-queue-monitor.alerts.max_pending', null);
    config()->set('filament-queue-monitor.alerts.queues', []);
    config()->set('filament-queue-monitor.alerts.cooldown_minutes', 30);
});

afterEach(function () {
    Carbon::setTestNow();
});

function queueJob(string $queue, int $availableMinutesAgo, ?int $reservedMinutesAgo = null): void
{
    DB::table('jobs')->insert([
        'queue' => $queue,
        'payload' => json_encode(['uuid' => (string) Str::uuid(), 'displayName' => 'App\\Jobs\\Work', 'job' => 'Illuminate\\Queue\\CallQueuedHandler@call', 'data' => []]),
        'attempts' => $reservedMinutesAgo === null ? 0 : 1,
        'reserved_at' => $reservedMinutesAgo === null ? null : now()->subMinutes($reservedMinutesAgo)->timestamp,
        'available_at' => now()->subMinutes($availableMinutesAgo)->timestamp,
        'created_at' => now()->subMinutes($availableMinutesAgo)->timestamp,
    ]);
}

function failJob(string $job, Carbon $at, string $queue = 'default'): void
{
    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'database',
        'queue' => $queue,
        'payload' => json_encode(['displayName' => $job, 'job' => $job, 'data' => []]),
        'exception' => 'RuntimeException: boom',
        'failed_at' => $at->toDateTimeString(),
    ]);
}

function sentAlerts(): array
{
    $sent = [];

    Notification::assertSentTo(
        new AnonymousNotifiable(),
        QueueAlertNotification::class,
        function (QueueAlertNotification $notification) use (&$sent): bool {
            $sent[] = $notification;

            return true;
        },
    );

    return $sent;
}

it('mails when the oldest ready job has waited past the limit', function () {
    queueJob('emails', 15);
    queueJob('emails', 1);

    $this->artisan('queue-monitor:check')->assertSuccessful();

    $sent = sentAlerts();

    expect($sent)->toHaveCount(1)
        ->and($sent[0]->resolved)->toBeFalse()
        ->and($sent[0]->alerts)->toHaveCount(1)
        ->and($sent[0]->alerts[0]->type)->toBe(QueueAlert::WAIT)
        ->and($sent[0]->alerts[0]->queue)->toBe('emails')
        ->and($sent[0]->alerts[0]->value)->toBe(15 * 60);

    Notification::assertSentOnDemand(
        QueueAlertNotification::class,
        fn ($notification, $channels, $notifiable): bool => $notifiable->routes['mail'] === ['ops@example.com', 'lead@example.com'],
    );
});

it('stays quiet while every queue is moving', function () {
    queueJob('emails', 2);
    queueJob('emails', 0, reservedMinutesAgo: 0);

    $this->artisan('queue-monitor:check')
        ->expectsOutputToContain('No queue problems found.')
        ->assertSuccessful();

    Notification::assertNothingSent();
});

it('does not count delayed or reserved jobs as waiting', function () {
    // A job delayed into the future and one a worker holds are not waiting
    // for a worker, however old they are.
    DB::table('jobs')->insert([
        'queue' => 'reports',
        'payload' => '{}',
        'attempts' => 0,
        'reserved_at' => null,
        'available_at' => now()->addHour()->timestamp,
        'created_at' => now()->subDay()->timestamp,
    ]);
    queueJob('reports', 120, reservedMinutesAgo: 1);

    $this->artisan('queue-monitor:check')->assertSuccessful();

    Notification::assertNothingSent();
});

it('announces a persisting problem again only after the cooldown', function () {
    queueJob('emails', 15);

    $this->artisan('queue-monitor:check');
    Carbon::setTestNow(now()->addMinutes(10));
    $this->artisan('queue-monitor:check');

    expect(sentAlerts())->toHaveCount(1);

    Carbon::setTestNow(now()->addMinutes(21));
    $this->artisan('queue-monitor:check');

    expect(sentAlerts())->toHaveCount(2);
});

it('mails once when an announced problem is over', function () {
    queueJob('emails', 15);
    $this->artisan('queue-monitor:check');

    DB::table('jobs')->delete();
    Carbon::setTestNow(now()->addMinute());
    $this->artisan('queue-monitor:check')->expectsOutputToContain('Queue emails is back to normal.');

    Carbon::setTestNow(now()->addMinute());
    $this->artisan('queue-monitor:check');

    $sent = sentAlerts();

    expect($sent)->toHaveCount(2)
        ->and($sent[1]->resolved)->toBeTrue()
        ->and($sent[1]->alerts[0]->key())->toBe('wait:emails');
});

it('can leave out the resolved mail and still fire the event', function () {
    config()->set('filament-queue-monitor.alerts.notify_resolved', false);
    Event::fake([QueueAlertsResolved::class]);

    queueJob('emails', 15);
    $this->artisan('queue-monitor:check');
    DB::table('jobs')->delete();
    $this->artisan('queue-monitor:check');

    expect(sentAlerts())->toHaveCount(1);
    Event::assertDispatched(QueueAlertsResolved::class, fn ($event): bool => $event->alerts[0]->queue === 'emails');
});

it('fires an event for other channels and needs no mail address for it', function () {
    config()->set('filament-queue-monitor.alerts.mail_to', null);
    Event::fake([QueueAlertsRaised::class]);

    queueJob('emails', 15);
    $this->artisan('queue-monitor:check')->assertSuccessful();

    Notification::assertNothingSent();
    Event::assertDispatched(QueueAlertsRaised::class, fn ($event): bool => $event->alerts[0]->key() === 'wait:emails');
});

it('applies per-queue limits from the env string form', function () {
    config()->set('filament-queue-monitor.alerts.queues', 'emails=5, reports=0');

    queueJob('emails', 6);
    queueJob('reports', 300);

    $this->artisan('queue-monitor:check');

    $sent = sentAlerts();

    expect($sent[0]->alerts)->toHaveCount(1)
        ->and($sent[0]->alerts[0]->queue)->toBe('emails')
        ->and($sent[0]->alerts[0]->threshold)->toBe(5 * 60);
});

it('applies per-queue limits from the array form, backlog included', function () {
    config()->set('filament-queue-monitor.alerts.queues', [
        'emails' => ['max_wait_minutes' => 0, 'max_pending' => 3],
        'reports' => 60,
    ]);

    foreach (range(1, 3) as $i) {
        queueJob('emails', 30);
    }
    queueJob('reports', 30);

    $this->artisan('queue-monitor:check');

    $alerts = sentAlerts()[0]->alerts;

    expect($alerts)->toHaveCount(1)
        ->and($alerts[0]->type)->toBe(QueueAlert::BACKLOG)
        ->and($alerts[0]->value)->toBe(3)
        ->and(AlertThresholds::forQueue('reports')->maxWaitMinutes)->toBe(60)
        ->and(AlertThresholds::forQueue('other')->maxWaitMinutes)->toBe(10);
});

it('reports jobs stuck past the threshold', function () {
    config()->set('filament-queue-monitor.stuck_jobs.threshold_hours', 2);
    queueJob('reports', 200, reservedMinutesAgo: 180);

    $this->artisan('queue-monitor:check');

    $alert = sentAlerts()[0]->alerts[0];

    expect($alert->type)->toBe(QueueAlert::STUCK)
        ->and($alert->value)->toBe(1)
        ->and($alert->threshold)->toBe(2);
});

it('takes the existing failed jobs as the starting point', function () {
    failJob('App\\Jobs\\Old', now()->subDay());

    $this->artisan('queue-monitor:check');

    Notification::assertNothingSent();
});

it('reports failures since the last check, grouped by job', function () {
    $this->artisan('queue-monitor:check');

    Carbon::setTestNow(now()->addMinute());
    failJob('App\\Jobs\\SendOrder', now());
    failJob('App\\Jobs\\SendOrder', now());
    failJob('App\\Notifications\\CustomerMail', now());
    $this->artisan('queue-monitor:check');

    Carbon::setTestNow(now()->addMinute());
    $this->artisan('queue-monitor:check');

    $sent = sentAlerts();

    expect($sent)->toHaveCount(1)
        ->and($sent[0]->alerts[0]->type)->toBe(QueueAlert::FAILED)
        ->and($sent[0]->alerts[0]->value)->toBe(3)
        ->and($sent[0]->alerts[0]->jobs)->toBe([
            'App\\Jobs\\SendOrder' => 2,
            'App\\Notifications\\CustomerMail' => 1,
        ]);
});

it('keeps failures held back by the cooldown for the next mail', function () {
    $this->artisan('queue-monitor:check');

    Carbon::setTestNow(now()->addMinute());
    failJob('App\\Jobs\\A', now());
    $this->artisan('queue-monitor:check');

    Carbon::setTestNow(now()->addMinute());
    failJob('App\\Jobs\\B', now());
    $this->artisan('queue-monitor:check');

    Carbon::setTestNow(now()->addMinutes(30));
    $this->artisan('queue-monitor:check');

    $sent = sentAlerts();

    expect($sent)->toHaveCount(2)
        ->and($sent[1]->alerts[0]->jobs)->toBe(['App\\Jobs\\B' => 1]);
});

it('does not announce a failure twice when it shares a second with the marker', function () {
    $this->artisan('queue-monitor:check');

    Carbon::setTestNow(now()->addMinute());
    failJob('App\\Jobs\\A', now());
    $this->artisan('queue-monitor:check');

    // Same second as the one already announced, after the cooldown.
    failJob('App\\Jobs\\B', now());
    Carbon::setTestNow(now()->addMinutes(31));
    $this->artisan('queue-monitor:check');

    $sent = sentAlerts();

    expect($sent)->toHaveCount(2)
        ->and($sent[1]->alerts[0]->jobs)->toBe(['App\\Jobs\\B' => 1]);
});

it('tries again next run when the mail could not be sent', function () {
    Notification::swap(new class
    {
        public function sendNow(): never
        {
            throw new RuntimeException('smtp down');
        }
    });

    queueJob('emails', 15);

    $this->artisan('queue-monitor:check')
        ->expectsOutputToContain('Could not send the alert: smtp down')
        ->assertSuccessful();

    expect(app(\BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts\AlertState::class)->lastNotifiedAt('wait:emails'))->toBeNull();
});

it('renders the mail in the application locale', function () {
    app()->setLocale('ru');

    $mail = (new QueueAlertNotification([
        new QueueAlert(QueueAlert::WAIT, 'emails', 900, 600),
        new QueueAlert(QueueAlert::FAILED, null, 2, 0, ['App\\Jobs\\SendOrder' => 2]),
    ]))->toMail(new AnonymousNotifiable());

    expect($mail->subject)->toContain('найдены проблемы (2)')
        ->and($mail->introLines)->toContain('Очередь emails: самое старое задание ждёт 15 мин (порог 10 мин).')
        ->and($mail->introLines)->toContain('App\\Jobs\\SendOrder — 2');

    app()->setLocale('en');
});

it('does not schedule the check while alerts are off', function () {
    $checks = fn () => collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains($event->command ?? '', 'queue-monitor:check'));

    expect($checks())->toBeEmpty();
});

it('schedules the check every minute when alerts are enabled', function () {
    config()->set('filament-queue-monitor.alerts.enabled', true);

    $checks = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains($event->command ?? '', 'queue-monitor:check'));

    expect($checks)->toHaveCount(1)
        ->and($checks->first()->expression)->toBe('* * * * *');
});

it('leaves scheduling to the app when asked to', function () {
    config()->set('filament-queue-monitor.alerts.enabled', true);
    config()->set('filament-queue-monitor.alerts.schedule', 'false');

    $checks = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains($event->command ?? '', 'queue-monitor:check'));

    expect($checks)->toBeEmpty();
});

function alertRoutes(): array
{
    $routes = [];

    Notification::assertSentTo(
        new AnonymousNotifiable(),
        QueueAlertNotification::class,
        function (QueueAlertNotification $notification, array $channels, AnonymousNotifiable $notifiable) use (&$routes): bool {
            $routes[] = (array) $notifiable->routeNotificationFor('mail');

            return true;
        },
    );

    return $routes;
}

it('adds the addresses returned by the recipients class to mail_to', function () {
    StaticRecipients::$addresses = collect(['dev@example.com', 'OPS@example.com', '', ' qa@example.com ']);
    config()->set('filament-queue-monitor.alerts.recipients', StaticRecipients::class);

    queueJob('emails', 15);
    $this->artisan('queue-monitor:check')->assertSuccessful();

    expect(alertRoutes()[0])->toBe(['ops@example.com', 'lead@example.com', 'dev@example.com', 'qa@example.com']);
});

it('mails only the recipients class when mail_to is empty', function () {
    StaticRecipients::$addresses = ['dev@example.com'];
    config()->set('filament-queue-monitor.alerts.mail_to', null);
    config()->set('filament-queue-monitor.alerts.recipients', StaticRecipients::class);

    queueJob('emails', 15);
    $this->artisan('queue-monitor:check')->assertSuccessful();

    expect(alertRoutes()[0])->toBe(['dev@example.com']);
});

it('sends no mail when neither mail_to nor the recipients class has an address', function () {
    StaticRecipients::$addresses = [];
    config()->set('filament-queue-monitor.alerts.mail_to', null);
    config()->set('filament-queue-monitor.alerts.recipients', StaticRecipients::class);

    queueJob('emails', 15);
    $this->artisan('queue-monitor:check')->assertSuccessful();

    Notification::assertNothingSent();
});

it('still mails mail_to when the recipients class fails', function () {
    config()->set('filament-queue-monitor.alerts.recipients', FailingRecipients::class);

    queueJob('emails', 15);
    $this->artisan('queue-monitor:check')->assertSuccessful();

    expect(alertRoutes()[0])->toBe(['ops@example.com', 'lead@example.com']);
});

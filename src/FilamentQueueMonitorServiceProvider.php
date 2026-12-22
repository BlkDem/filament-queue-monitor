<?php

namespace BlkDem\FilamentQueueMonitor;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Drivers\DatabaseQueueMonitorDriver;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Drivers\RedisQueueMonitorDriver;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Listeners\RecordQueueMetrics;
use BlkDem\FilamentQueueMonitor\QueueMonitor\QueueMonitorManager;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Statistics\CompletedJobsStorage;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Statistics\MetricsStorage;
use BlkDem\FilamentQueueMonitor\Support\Trans;

class FilamentQueueMonitorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/resources/config/filament-queue-monitor.php',
            'filament-queue-monitor'
        );

        $this->registerManager();
        $this->registerMetricsStorage();
        $this->registerEventListeners();

        $this->commands([
            Console\InstallCommand::class,
            Console\PruneCommand::class,
            Console\CheckCommand::class,
        ]);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(
            __DIR__ . '/resources/lang',
            Trans::NAMESPACE
        );

        $this->loadViewsFrom(
            __DIR__ . '/resources/views',
            'filament-queue-monitor'
        );

        $this->registerViewComponents();
        $this->registerPruneSchedule();
        $this->registerAlertSchedule();

        if (config('filament-queue-monitor.enabled', true)) {
            $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');
        }

        $this->publishes([
            __DIR__ . '/Database/Migrations' => database_path('migrations'),
        ], 'filament-queue-monitor-migrations');

        $this->publishes([
            __DIR__ . '/resources/config/filament-queue-monitor.php' => config_path('filament-queue-monitor.php'),
        ], 'filament-queue-monitor-config');

        $this->publishes([
            __DIR__ . '/resources/views' => resource_path('views/vendor/filament-queue-monitor'),
        ], 'filament-queue-monitor-views');

        $this->publishes([
            __DIR__ . '/resources/lang' => lang_path('vendor/'.Trans::NAMESPACE),
        ], 'filament-queue-monitor-lang');
    }

    /**
     * Every page goes through the same shell, so the frame is written once.
     * Registering it as a component rather than including the partial by hand
     * keeps the slots visible at the call site.
     */
    protected function registerViewComponents(): void
    {
        Blade::component('filament-queue-monitor::pages.partials.page-shell', 'page-shell');
    }

    /**
     * The completed jobs table stores a full payload per run, so it only
     * grows until something prunes it. Registered through the container so the
     * command is only added when the scheduler itself is being built, not on
     * every request.
     */
    protected function registerPruneSchedule(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            // Read at resolution time rather than at boot, so the setting is
            // honoured whenever it is evaluated.
            if (! config('filament-queue-monitor.metrics.auto_prune', true)) {
                return;
            }

            $schedule->command('queue-monitor:prune')
                ->daily()
                ->withoutOverlapping();
        });
    }

    /**
     * Alerts are off until asked for: a check every minute that mails
     * someone is not something to start doing on install.
     */
    protected function registerAlertSchedule(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            if (! $this->switchedOn(config('filament-queue-monitor.alerts.enabled', false))
                || ! $this->switchedOn(config('filament-queue-monitor.alerts.schedule', true))) {
                return;
            }

            $schedule->command('queue-monitor:check')
                ->everyMinute()
                ->withoutOverlapping(10);
        });
    }

    protected function switchedOn(mixed $value): bool
    {
        if (is_string($value)) {
            return ! in_array(strtolower(trim($value)), ['0', 'false', 'no', 'off', ''], true);
        }

        return (bool) $value;
    }

    protected function registerManager(): void
    {
        $this->app->singleton(QueueMonitorManager::class, function ($app) {
            return new QueueMonitorManager($app);
        });

        // Scoped, not bound: the dashboard asks five widgets for the same
        // queue list in one render, and a fresh instance per resolution threw
        // that memoisation away. Scoped shares within a request and is flushed
        // between requests under octane, which is the lifetime the cache needs.
        $this->app->scoped(RedisQueueMonitorDriver::class, function () {
            return new RedisQueueMonitorDriver();
        });

        $this->app->scoped(DatabaseQueueMonitorDriver::class, function () {
            return new DatabaseQueueMonitorDriver();
        });
    }

    protected function registerMetricsStorage(): void
    {
        $this->app->singleton(MetricsStorage::class, function () {
            return new MetricsStorage();
        });

        $this->app->singleton(CompletedJobsStorage::class, function () {
            return new CompletedJobsStorage();
        });
    }

    protected function registerEventListeners(): void
    {
        $events = $this->app->make('events');

        $events->listen(
            \Illuminate\Queue\Events\JobProcessing::class,
            [RecordQueueMetrics::class, 'handleProcessing']
        );

        $events->listen(
            \Illuminate\Queue\Events\JobProcessed::class,
            [RecordQueueMetrics::class, 'handleProcessed']
        );

        $events->listen(
            \Illuminate\Queue\Events\JobFailed::class,
            [RecordQueueMetrics::class, 'handleFailed']
        );
    }
}

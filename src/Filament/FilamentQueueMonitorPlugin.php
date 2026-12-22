<?php

namespace BlkDem\FilamentQueueMonitor\Filament;

use Filament\Contracts\Plugin;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Illuminate\Support\Arr;
use BlkDem\FilamentQueueMonitor\Filament\Pages\Dashboard;
use BlkDem\FilamentQueueMonitor\Filament\Pages\FailedJobs\ListFailedJobs;
use BlkDem\FilamentQueueMonitor\Filament\Pages\FailedJobs\ViewFailedJob;
use BlkDem\FilamentQueueMonitor\Filament\Pages\Jobs\ListCompletedJobs;
use BlkDem\FilamentQueueMonitor\Filament\Pages\Jobs\ListDelayedJobs;
use BlkDem\FilamentQueueMonitor\Filament\Pages\Jobs\ListCompletedJobRuns;
use BlkDem\FilamentQueueMonitor\Filament\Pages\Jobs\ListJobs;
use BlkDem\FilamentQueueMonitor\Filament\Pages\Jobs\ViewCompletedJob;
use BlkDem\FilamentQueueMonitor\Filament\Pages\Jobs\ViewCompletedJobRun;
use BlkDem\FilamentQueueMonitor\Filament\Pages\Queues\ListQueues;
use BlkDem\FilamentQueueMonitor\Filament\Pages\Queues\ViewQueue;
use BlkDem\FilamentQueueMonitor\Filament\Widgets\JobBreakdownWidget;
use BlkDem\FilamentQueueMonitor\Filament\Widgets\QueueActivityWidget;
use BlkDem\FilamentQueueMonitor\Filament\Widgets\QueueCountersWidget;
use BlkDem\FilamentQueueMonitor\Filament\Widgets\QueueStatsOverviewWidget;
use BlkDem\FilamentQueueMonitor\Support\Trans;

class FilamentQueueMonitorPlugin implements Plugin
{
    /**
     * @var list<class-string>
     */
    protected const WIDGETS = [
        QueueStatsOverviewWidget::class,
        QueueCountersWidget::class,
        QueueActivityWidget::class,
        JobBreakdownWidget::class,
    ];

    protected bool $dashboardWidgets = false;

    public function getId(): string
    {
        return 'filamentQueueMonitor';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            Dashboard::class,
            ListQueues::class,
            ViewQueue::class,
            ListJobs::class,
            ListDelayedJobs::class,
            ListCompletedJobs::class,
            ViewCompletedJob::class,
            ListCompletedJobRuns::class,
            ViewCompletedJobRun::class,
            ListFailedJobs::class,
            ViewFailedJob::class,
        ]);

        // The monitor's own dashboard renders these, and Livewire has to know
        // them for that. Registering them with ->widgets() also put them on
        // the panel's main dashboard, in front of everyone who opens the panel,
        // so they are registered as components only unless asked for.
        $panel->livewireComponents(self::WIDGETS);

        if ($this->dashboardWidgets) {
            $panel->widgets(self::WIDGETS);
        }
    }

    /**
     * Also show the monitor's widgets on the panel's main dashboard.
     */
    public function dashboardWidgets(bool $condition = true): static
    {
        $this->dashboardWidgets = $condition;

        return $this;
    }

    /**
     * The group is added once the host has configured the panel, not on
     * register. Registered early it went ahead of every group the host lists
     * after ->plugins(), and as a plain string it broke a host that declares
     * its groups as NavigationGroup objects: Filament reads the first group to
     * decide how to sort the rest and threw a TypeError on the string.
     */
    public function boot(Panel $panel): void
    {
        if (! (bool) config('filament-queue-monitor.navigation.enabled', true)) {
            return;
        }

        $label = Trans::navigationGroup();
        $groups = $panel->getNavigationGroups();

        foreach ($groups as $key => $group) {
            $existing = match (true) {
                $group instanceof NavigationGroup => $group->getLabel(),
                is_string($key) => $key,
                default => $group,
            };

            // The host placed or styled the group itself: leave it alone.
            if ($existing === $label) {
                return;
            }
        }

        $first = Arr::first($groups);

        $panel->navigationGroups([
            $first === null || $first instanceof NavigationGroup ? NavigationGroup::make($label) : $label,
        ]);
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        return app(static::class);
    }
}

<?php

use BlkDem\FilamentQueueMonitor\Filament\FilamentQueueMonitorPlugin;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;

/**
 * Filament sorts groups by the type of the first one registered: a host with
 * NavigationGroup objects and one string from a plugin threw a TypeError while
 * building the sidebar. So every group must end up of one type.
 */
function bootPanel(Panel $panel): array
{
    $panel->boot();

    $groups = array_values($panel->getNavigationGroups());
    $types = array_unique(array_map(fn ($group) => is_object($group) ? $group::class : gettype($group), $groups));

    expect($types)->toHaveCount(1);

    return array_map(fn ($group) => $group instanceof NavigationGroup ? $group->getLabel() : $group, $groups);
}

function adminPanel(): Panel
{
    return Panel::make()->id('admin')->path('admin')->default();
}

beforeEach(function () {
    app()->setLocale('en');
});

it('builds the navigation for a host that declares groups as objects', function () {
    // Plugin listed first, as hosts usually do: the group must still come after theirs.
    $panel = adminPanel()
        ->plugin(FilamentQueueMonitorPlugin::make())
        ->navigationGroups([NavigationGroup::make('Shop'), NavigationGroup::make('System')]);

    expect(bootPanel($panel))->toBe(['Shop', 'System', 'Queue Monitor']);
});

it('builds the navigation for a host that declares groups as strings', function () {
    $panel = adminPanel()
        ->navigationGroups(['Shop', 'System'])
        ->plugin(FilamentQueueMonitorPlugin::make());

    expect(bootPanel($panel))->toBe(['Shop', 'System', 'Queue Monitor']);
});

it('leaves a group the host declared itself alone', function () {
    $panel = adminPanel()
        ->navigationGroups([NavigationGroup::make('Queue Monitor')->collapsed(), NavigationGroup::make('System')])
        ->plugin(FilamentQueueMonitorPlugin::make());

    expect(bootPanel($panel))->toBe(['Queue Monitor', 'System'])
        ->and($panel->getNavigationGroups()[0]->isCollapsed())->toBeTrue();
});

it('adds no group when navigation is turned off', function () {
    config()->set('filament-queue-monitor.navigation.enabled', false);

    $panel = adminPanel()->navigationGroups(['System'])->plugin(FilamentQueueMonitorPlugin::make());
    $panel->boot();

    expect($panel->getNavigationGroups())->toBe(['System']);
});

it('keeps its widgets off the panel dashboard unless asked', function () {
    $panel = adminPanel()->plugin(FilamentQueueMonitorPlugin::make());

    $widgets = array_map(fn ($widget) => is_string($widget) ? $widget : $widget->widget, $panel->getWidgets());

    expect($widgets)->not->toContain(\BlkDem\FilamentQueueMonitor\Filament\Widgets\QueueStatsOverviewWidget::class)
        // Registered for Livewire all the same, or the monitor's own dashboard
        // could not render them. The panel keeps no public getter for it.
        ->and(array_values((fn () => $this->livewireComponents)->call($panel)))
        ->toContain(\BlkDem\FilamentQueueMonitor\Filament\Widgets\QueueStatsOverviewWidget::class)
        ->toContain(\BlkDem\FilamentQueueMonitor\Filament\Widgets\JobBreakdownWidget::class);
});

it('puts its widgets on the panel dashboard when asked', function () {
    $panel = adminPanel()->plugin(FilamentQueueMonitorPlugin::make()->dashboardWidgets());

    $widgets = array_map(fn ($widget) => is_string($widget) ? $widget : $widget->widget, $panel->getWidgets());

    expect($widgets)->toContain(\BlkDem\FilamentQueueMonitor\Filament\Widgets\QueueStatsOverviewWidget::class);
});

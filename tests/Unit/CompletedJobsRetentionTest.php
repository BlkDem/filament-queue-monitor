<?php

use BlkDem\FilamentQueueMonitor\QueueMonitor\Statistics\CompletedJobsStorage;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Statistics\MetricsStorage;
use Illuminate\Support\Facades\DB;

it('records every completed run by default', function () {
    $storage = app(CompletedJobsStorage::class);

    $storage->record('database', 'default', 'App\\Jobs\\RecalculateAggregates');

    expect(DB::table('queue_monitor_completed_jobs')->count())->toBe(1);
});

it('skips completed runs of excluded job classes', function (mixed $except) {
    config()->set('filament-queue-monitor.metrics.completed_jobs_except', $except);
    $storage = app(CompletedJobsStorage::class);

    $storage->record('database', 'default', 'App\\Jobs\\RecalculateAggregates');
    $storage->record('database', 'default', 'App\\Jobs\\SendOrder');

    expect(DB::table('queue_monitor_completed_jobs')->pluck('job')->all())->toBe(['App\\Jobs\\SendOrder']);
})->with([
    'class name' => ['App\\Jobs\\RecalculateAggregates'],
    'leading backslash' => ['\\App\\Jobs\\RecalculateAggregates'],
    'short name' => ['RecalculateAggregates'],
    'wildcard' => ['*Aggregates'],
    'env list' => [' App\\Jobs\\Other , RecalculateAggregates '],
]);

it('can turn completed runs off while metrics keep counting', function () {
    config()->set('filament-queue-monitor.metrics.record_completed_jobs', 'false');

    app(CompletedJobsStorage::class)->record('database', 'default', 'App\\Jobs\\SendOrder');
    app(MetricsStorage::class)->record('database', 'default', now()->startOfMinute()->format('Y-m-d H:i:s'), processed: 1, job: 'App\\Jobs\\SendOrder');

    expect(DB::table('queue_monitor_completed_jobs')->count())->toBe(0)
        ->and(DB::table('queue_monitor_metrics')->sum('processed'))->toBe(1);
});

it('prunes completed runs in chunks until none are left', function () {
    config()->set('filament-queue-monitor.metrics.prune_chunk_size', 3);
    $old = now()->subDays(40)->toDateTimeString();

    DB::table('queue_monitor_completed_jobs')->insert(array_map(fn (int $i): array => [
        'connection' => 'database',
        'queue' => 'default',
        'job' => 'App\\Jobs\\Work',
        'runtime' => 0.1,
        'finished_at' => $old,
        'created_at' => $old,
        'updated_at' => $old,
    ], range(1, 10)));

    app(CompletedJobsStorage::class)->record('database', 'default', 'App\\Jobs\\Recent');

    expect(app(CompletedJobsStorage::class)->prune(30))->toBe(10)
        ->and(DB::table('queue_monitor_completed_jobs')->pluck('job')->all())->toBe(['App\\Jobs\\Recent']);
});

it('prunes metrics in chunks until none are left', function () {
    config()->set('filament-queue-monitor.metrics.prune_chunk_size', 2);
    $storage = app(MetricsStorage::class);

    foreach (range(1, 5) as $i) {
        $storage->record('database', 'default', now()->subDays(40)->addMinutes($i)->format('Y-m-d H:i:s'), processed: 1, job: 'App\\Jobs\\Work');
    }
    $storage->record('database', 'default', now()->startOfMinute()->format('Y-m-d H:i:s'), processed: 1, job: 'App\\Jobs\\Work');

    expect($storage->prune(30))->toBe(5)
        ->and(DB::table('queue_monitor_metrics')->count())->toBe(1);
});

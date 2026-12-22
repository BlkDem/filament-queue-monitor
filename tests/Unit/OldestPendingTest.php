<?php

use BlkDem\FilamentQueueMonitor\Filament\Pages\Queues\ListQueues;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Drivers\RedisQueueMonitorDriver;
use BlkDem\FilamentQueueMonitor\QueueMonitor\QueueMonitorManager;
use BlkDem\FilamentQueueMonitor\Support\Trans;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

beforeEach(function () {
    Carbon::setTestNow('2026-03-02 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function insertJob(string $queue, int $availableAt, ?int $reservedAt = null): void
{
    DB::table('jobs')->insert([
        'queue' => $queue,
        'payload' => json_encode(['displayName' => 'App\\Jobs\\Work', 'data' => []]),
        'attempts' => 0,
        'reserved_at' => $reservedAt,
        'available_at' => $availableAt,
        'created_at' => $availableAt,
    ]);
}

it('reports when the oldest ready database job became available', function () {
    insertJob('emails', now()->subMinutes(7)->timestamp);
    insertJob('emails', now()->subMinutes(2)->timestamp);
    // Older, but held by a worker or not due yet: neither is waiting.
    insertJob('emails', now()->subHour()->timestamp, reservedAt: now()->subMinute()->timestamp);
    insertJob('emails', now()->addMinutes(5)->timestamp);

    $info = app(QueueMonitorManager::class)->driver('database')->info('emails');

    expect($info->oldestPendingAt?->timestamp)->toBe(now()->subMinutes(7)->timestamp)
        ->and($info->oldestPendingWaitSeconds())->toBe(7 * 60);
});

it('reports no wait for a database queue with nothing ready', function () {
    insertJob('emails', now()->addMinutes(5)->timestamp);

    $stats = app(QueueMonitorManager::class)->driver('database')->stats('emails');

    expect($stats->oldestPendingAt)->toBeNull()
        ->and($stats->oldestPendingWaitSeconds())->toBeNull();
});

it('reads the oldest ready redis job from the head of the list', function () {
    config()->set('filament-queue-monitor.driver', 'redis');
    Redis::connection()->flushDB();

    // Laravel pushes to the tail, so the head is the oldest.
    Redis::connection()->rpush('queues:emails', json_encode(['uuid' => 'a', 'displayName' => 'Old', 'createdAt' => now()->subMinutes(9)->timestamp]));
    Redis::connection()->rpush('queues:emails', json_encode(['uuid' => 'b', 'displayName' => 'New', 'createdAt' => now()->subMinute()->timestamp]));

    try {
        $stats = app(RedisQueueMonitorDriver::class)->stats('emails');

        expect($stats->oldestPendingWaitSeconds())->toBe(9 * 60);
    } finally {
        Redis::connection()->flushDB();
    }
});

it('leaves the redis wait unknown when the payload carries no time', function () {
    config()->set('filament-queue-monitor.driver', 'redis');
    Redis::connection()->flushDB();

    Redis::connection()->rpush('queues:emails', json_encode(['uuid' => 'a', 'displayName' => 'Old']));

    try {
        expect(app(RedisQueueMonitorDriver::class)->stats('emails')->oldestPendingAt)->toBeNull();
    } finally {
        Redis::connection()->flushDB();
    }
});

it('formats a wait to the second, minute and hour', function () {
    expect(Trans::waitFor(null))->toBe('—')
        ->and(Trans::waitFor(42))->toBe('42 s')
        ->and(Trans::waitFor(15 * 60 + 59))->toBe('15 min')
        ->and(Trans::waitFor(2 * 3600 + 5 * 60))->toBe('2 h 5 min');

    app()->setLocale('ru');

    expect(Trans::waitFor(2 * 3600 + 5 * 60))->toBe('2 ч 5 мин');

    app()->setLocale('en');
});

it('lists the oldest wait per queue on the queues page', function () {
    insertJob('emails', now()->subMinutes(7)->timestamp);

    $page = new ListQueues();
    $records = (fn () => $this->resolveAllRecords())->call($page);

    expect($records[0]['queue'])->toBe('emails')
        ->and($records[0]['oldestWait'])->toBe(7 * 60);
});

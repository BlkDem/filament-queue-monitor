<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\Drivers;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Contracts\QueueMonitorDriver;
use BlkDem\FilamentQueueMonitor\QueueMonitor\DTO\FailedJobInfo;
use BlkDem\FilamentQueueMonitor\QueueMonitor\DTO\JobInfo;
use BlkDem\FilamentQueueMonitor\QueueMonitor\DTO\QueueInfo;
use BlkDem\FilamentQueueMonitor\QueueMonitor\DTO\QueueStats;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Support\HandlesFailedJobs;
use BlkDem\FilamentQueueMonitor\Support\MonitoredConnection;

class DatabaseQueueMonitorDriver implements QueueMonitorDriver
{
    use HandlesFailedJobs;

    protected ConnectionInterface $database;

    protected string $table;

    protected string $connection;

    protected string $queueConnection;

    /**
     * @var list<QueueInfo>|null
     */
    protected ?array $cachedQueues = null;

    public function __construct()
    {
        $queueConnection = MonitoredConnection::nameFor('database');

        $this->table = config("queue.connections.{$queueConnection}.table") ?: 'jobs';
        $this->queueConnection = $queueConnection;
        $this->connection = config("queue.connections.{$queueConnection}.connection")
            ?? config('database.default');
        $this->database = app('db')->connection($this->connection);
    }

    public function getQueues(): array
    {
        // One pass per request, for the same reason as the redis driver: five
        // widgets ask for this on one dashboard render and each pass costs
        // three queries plus a failure count per queue.
        if ($this->cachedQueues !== null) {
            return $this->cachedQueues;
        }

        $queueNames = $this->database->table($this->table)
            ->distinct()
            ->orderBy('queue', 'asc')
            ->pluck('queue');

        $queues = [];

        foreach ($queueNames as $queue) {
            $queues[] = $this->info((string) $queue);
        }

        if (empty($queues)) {
            $configuredQueue = config("queue.connections.{$this->queueConnection}.queue", 'default');
            $configuredQueue = is_array($configuredQueue) ? ($configuredQueue[0] ?? 'default') : $configuredQueue;
            $queues[] = $this->info($configuredQueue ?: 'default');
        }

        return $this->cachedQueues = $queues;
    }

    /**
     * For a long-lived process such as a queue worker, where a request-scoped
     * cache would go stale.
     */
    public function forgetCachedQueues(): void
    {
        $this->cachedQueues = null;
    }

    public function stats(string $queue): QueueStats
    {
        $pending = (int) $this->database->table($this->table)
            ->where('queue', $queue)
            ->whereNull('reserved_at')
            ->where('available_at', '<=', now()->timestamp)
            ->count();

        $delayed = (int) $this->database->table($this->table)
            ->where('queue', $queue)
            ->whereNull('reserved_at')
            ->where('available_at', '>', now()->timestamp)
            ->count();

        $reserved = (int) $this->database->table($this->table)
            ->where('queue', $queue)
            ->whereNotNull('reserved_at')
            ->count();

        $failed = $this->countFailedJobsForQueue($queue);

        // available_at rather than created_at: a released or delayed job is
        // only waiting from the moment it could have run.
        $oldestAvailableAt = $pending > 0
            ? $this->database->table($this->table)
                ->where('queue', $queue)
                ->whereNull('reserved_at')
                ->where('available_at', '<=', now()->timestamp)
                ->min('available_at')
            : null;

        return new QueueStats(
            pending: $pending,
            processing: $reserved,
            delayed: $delayed,
            failed: $failed,
            total: $pending + $delayed + $reserved,
            oldestPendingAt: is_numeric($oldestAvailableAt)
                ? Carbon::createFromTimestamp((int) $oldestAvailableAt)
                : null,
        );
    }

    public function info(string $queue): QueueInfo
    {
        $stats = $this->stats($queue);

        $lastJob = $this->database->table($this->table)
            ->where('queue', $queue)
            ->orderBy('id', 'desc')
            ->limit(1)
            ->first();

        $lastActivityAt = null;

        if ($lastJob) {
            $lastActivity = $lastJob->created_at ?? $lastJob->available_at;

            if ($lastActivity !== null) {
                $lastActivityAt = Carbon::createFromTimestamp($lastActivity);
            }
        }

        if ($stats->failed > 0) {
            $lastActivityAt = $lastActivityAt ?? Carbon::now();
        }

        return new QueueInfo(
            name: $queue,
            pending: $stats->pending,
            processing: $stats->processing,
            delayed: $stats->delayed,
            failed: $stats->failed,
            total: $stats->total,
            lastActivityAt: $lastActivityAt,
            oldestPendingAt: $stats->oldestPendingAt,
        );
    }

    public function pendingJobs(string $queue, ?int $limit = null): iterable
    {
        $rows = $this->database->table($this->table)
            ->where('queue', $queue)
            ->whereNull('reserved_at')
            ->where('available_at', '<=', now()->timestamp)
            ->orderBy('id', 'asc')
            ->when($limit !== null && $limit > 0, fn ($query) => $query->limit($limit))
            ->get();

        return $this->rowsToJobInfo($rows);
    }

    public function processingJobs(string $queue, ?int $limit = null): iterable
    {
        $rows = $this->database->table($this->table)
            ->where('queue', $queue)
            ->whereNotNull('reserved_at')
            ->orderBy('reserved_at', 'desc')
            ->when($limit !== null && $limit > 0, fn ($query) => $query->limit($limit))
            ->get();

        return $this->rowsToJobInfo($rows);
    }

    public function delayedJobs(string $queue, ?int $limit = null): iterable
    {
        $rows = $this->database->table($this->table)
            ->where('queue', $queue)
            ->whereNull('reserved_at')
            ->where('available_at', '>', now()->timestamp)
            ->orderBy('available_at', 'asc')
            ->when($limit !== null && $limit > 0, fn ($query) => $query->limit($limit))
            ->get();

        return $this->rowsToJobInfo($rows);
    }

    public function failedJobs(?int $limit = null): iterable
    {
        return array_map(
            fn (object|array $record): FailedJobInfo => $this->parseFailedRecord($record),
            $this->failedRecords($limit),
        );
    }

    public function stuckJobsCount(int $thresholdHours): int
    {
        $threshold = now()->subHours($thresholdHours)->timestamp;

        return $this->database->table($this->table)
            ->whereNotNull('reserved_at')
            ->where('reserved_at', '<', $threshold)
            ->count();
    }

    public function findFailedJob(string $id): ?FailedJobInfo
    {
        $record = $this->getFailer()->find($id);

        if ($record === null) {
            return null;
        }

        return $this->parseFailedRecord($record);
    }

    public function retryFailedJob(string $id): void
    {
        $failer = $this->getFailer();
        $job = $failer->find($id);

        if ($job === null) {
            return;
        }

        $payload = $this->resetAttempts($this->failedStringValue($job, 'payload'));
        $payload = $this->refreshRetryUntil($payload);

        if ($payload === '') {
            return;
        }

        app('queue')->connection($this->failedStringValue($job, 'connection'))->pushRaw(
            $payload,
            $this->failedStringValue($job, 'queue')
        );

        $failer->forget($id);
        $this->forgetCachedFailedCounts();
        $this->forgetCachedQueues();
    }

    public function deleteFailedJob(string $id): void
    {
        $this->getFailer()->forget($id);
        $this->forgetCachedFailedCounts();
        $this->forgetCachedQueues();
    }

    protected function rowsToJobInfo(iterable $rows): array
    {
        $jobs = [];

        foreach ($rows as $row) {
            $data = $this->safeJsonDecode($row->payload ?? '');

            $jobs[] = new JobInfo(
                id: $row->id ?? null,
                uuid: $data['uuid'] ?? null,
                queue: $row->queue ?? '',
                job: $data['job'] ?? $data['displayName'] ?? '',
                attempts: $row->attempts ?? 0,
                createdAt: isset($row->created_at) ? Carbon::createFromTimestamp($row->created_at) : null,
                availableAt: isset($row->available_at) ? Carbon::createFromTimestamp($row->available_at) : null,
                reservedAt: isset($row->reserved_at) && $row->reserved_at ? Carbon::createFromTimestamp($row->reserved_at) : null,
                payload: $row->payload ?? '',
            );
        }

        return $jobs;
    }

    protected function monitoredQueueConnection(): string
    {
        return $this->queueConnection;
    }

    protected function parseFailedRecord(object|array $record): FailedJobInfo
    {
        $data = $this->safeJsonDecode($this->failedStringValue($record, 'payload'));

        $id = $this->failedJobValue($record, 'id');
        $uuid = $this->failedJobValue($record, 'uuid') ?? ($data['uuid'] ?? null);

        $failedAt = $this->failedJobValue($record, 'failed_at');

        return new FailedJobInfo(
            id: is_scalar($id) ? (string) $id : null,
            uuid: is_scalar($uuid) ? (string) $uuid : null,
            connection: $this->failedStringValue($record, 'connection'),
            queue: $this->failedStringValue($record, 'queue'),
            payload: $this->failedStringValue($record, 'payload'),
            exception: $this->failedStringValue($record, 'exception'),
            failedAt: $failedAt !== null ? Carbon::parse($failedAt) : null,
        );
    }

    protected function safeJsonDecode(string $payload): array
    {
        if (blank($payload)) {
            return [];
        }

        try {
            $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }
}

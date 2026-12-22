<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\Drivers;

use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Redis;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Contracts\QueueMonitorDriver;
use BlkDem\FilamentQueueMonitor\QueueMonitor\DTO\FailedJobInfo;
use BlkDem\FilamentQueueMonitor\QueueMonitor\DTO\JobInfo;
use BlkDem\FilamentQueueMonitor\QueueMonitor\DTO\QueueInfo;
use BlkDem\FilamentQueueMonitor\QueueMonitor\DTO\QueueStats;
use BlkDem\FilamentQueueMonitor\QueueMonitor\Support\HandlesFailedJobs;
use BlkDem\FilamentQueueMonitor\Support\MonitoredConnection;
use RuntimeException;
use Throwable;

class RedisQueueMonitorDriver implements QueueMonitorDriver
{
    use HandlesFailedJobs;

    protected ?string $connection;

    /**
     * The queue connection being monitored, as opposed to $connection, which
     * is the redis connection it stores its keys on.
     */
    protected string $queueConnection;

    /**
     * @var list<QueueInfo>|null
     */
    protected ?array $cachedQueues = null;

    public function __construct(
        protected ?RedisFactory $redis = null,
        ?string $connection = null,
    ) {
        $root = Redis::getFacadeRoot();

        $this->redis = $redis ?? ($root instanceof RedisFactory ? $root : null);
        $this->queueConnection = MonitoredConnection::nameFor('redis');

        // The queue's own redis connection unless one is configured here. It
        // used to default to "default", so a queue on a dedicated redis
        // connection was shown as empty.
        $this->connection = $connection
            ?: config('filament-queue-monitor.redis.connection')
            ?: config("queue.connections.{$this->queueConnection}.connection")
            ?: 'default';
    }

    public function getQueues(): array
    {
        // One pass per request. Every widget on the dashboard needs this list,
        // and each pass costs a scan plus four round trips per queue.
        if ($this->cachedQueues !== null) {
            return $this->cachedQueues;
        }

        $names = $this->knownQueues();

        if ($names === []) {
            // Same fallback as the database driver. Scanning redis only finds
            // queues that have held a job, so an idle app would otherwise show
            // an empty page and look broken.
            $names = [$this->fallbackQueueName()];
        }

        return $this->cachedQueues = array_values(array_map(
            fn (string $queue): QueueInfo => $this->info($queue),
            $names,
        ));
    }

    /**
     * For a long-lived process such as a queue worker, where a request-scoped
     * cache would go stale.
     */
    public function forgetCachedQueues(): void
    {
        $this->cachedQueues = null;
    }

    protected function fallbackQueueName(): string
    {
        $configured = config("queue.connections.{$this->queueConnection}.queue", 'default');
        $configured = is_array($configured) ? ($configured[0] ?? 'default') : $configured;

        return is_string($configured) && $configured !== '' ? $configured : 'default';
    }

    public function stats(string $queue): QueueStats
    {
        $redis = $this->redis();
        $queueKey = $this->getQueueKey($queue);
        $pending = max(0, (int) $redis->llen($queueKey));
        $processing = max(0, (int) $redis->zcard($queueKey.':reserved'));
        $delayed = max(0, (int) $redis->zcard($queueKey.':delayed'));

        return new QueueStats(
            pending: $pending,
            processing: $processing,
            delayed: $delayed,
            failed: $this->countFailedJobsForQueue($queue),
            total: $pending + $processing + $delayed,
            oldestPendingAt: $pending > 0 ? $this->oldestPendingAt($redis, $queueKey) : null,
        );
    }

    /**
     * Laravel pushes to the tail and pops from the head, so the head is the
     * job that has waited longest. A redis list keeps no timestamps of its
     * own: this is the payload's createdAt (Laravel 11+), the push time. A
     * job migrated from the delayed set has waited less than that, and on
     * Laravel 10 payloads carry no time at all, so the answer is null there.
     */
    protected function oldestPendingAt(mixed $redis, string $queueKey): ?Carbon
    {
        try {
            $payload = $redis->lindex($queueKey, 0);
        } catch (\Throwable) {
            return null;
        }

        if (! is_string($payload) || $payload === '') {
            return null;
        }

        $data = $this->safeJsonDecode($payload);

        return $this->timestampToCarbon($data['createdAt'] ?? $data['pushedAt'] ?? null);
    }

    public function pendingJobs(string $queue, ?int $limit = null): array
    {
        $payloads = $this->redis()->lrange($this->getQueueKey($queue), 0, $this->rangeEnd($limit));
        $jobs = [];

        foreach ((array) $payloads as $payload) {
            $jobs[] = $this->parseJob((string) $payload, $queue);
        }

        return $jobs;
    }

    public function processingJobs(string $queue, ?int $limit = null): array
    {
        $entries = $this->redis()->zrange($this->getQueueKey($queue).':reserved', 0, $this->rangeEnd($limit), true);
        $jobs = [];

        foreach ($this->scoredEntries($entries) as [$payload, $score]) {
            $job = $this->parseJob($payload, $queue);

            $jobs[] = new JobInfo(
                id: $job->id,
                uuid: $job->uuid,
                queue: $job->queue,
                job: $job->job,
                attempts: $job->attempts,
                createdAt: $job->createdAt,
                availableAt: null,
                reservedAt: $this->reservedAtFromScore($score),
                payload: $job->payload,
            );
        }

        return $jobs;
    }

    public function delayedJobs(string $queue, ?int $limit = null): array
    {
        $entries = $this->redis()->zrange($this->getQueueKey($queue).':delayed', 0, $this->rangeEnd($limit), true);
        $jobs = [];

        foreach ($this->scoredEntries($entries) as [$payload, $score]) {
            $job = $this->parseJob($payload, $queue);

            $jobs[] = new JobInfo(
                id: $job->id,
                uuid: $job->uuid,
                queue: $job->queue,
                job: $job->job,
                attempts: $job->attempts,
                createdAt: $job->createdAt,
                availableAt: $this->timestampToCarbon($score),
                reservedAt: null,
                payload: $job->payload,
            );
        }

        return $jobs;
    }

    public function info(string $queue): QueueInfo
    {
        $stats = $this->stats($queue);
        $redis = $this->redis();
        $queueKey = $this->getQueueKey($queue);

        // Newest outstanding job, not the oldest: the database driver reads the
        // highest id, so both drivers have to mean the same thing by last
        // activity. The queue is a FIFO list, so the newest is the last entry.
        $pendingCreatedAt = null;
        $pendingPayload = $redis->lindex($queueKey, -1);

        if (is_string($pendingPayload) && $pendingPayload !== '') {
            $pending = $this->safeJsonDecode($pendingPayload);
            $pendingCreatedAt = $this->timestampToCarbon($pending['createdAt'] ?? $pending['pushedAt'] ?? null);
        }

        // Both sets are scored by timestamp, so the newest is the highest score.
        $reservedAt = $this->newestScore($redis, $queueKey.':reserved')?->subSeconds($this->retryAfter());
        $delayedAt = $this->newestScore($redis, $queueKey.':delayed');

        $lastActivityAt = null;

        foreach ([$pendingCreatedAt, $reservedAt, $delayedAt] as $activityAt) {
            if ($activityAt instanceof Carbon && ($lastActivityAt === null || $activityAt->greaterThan($lastActivityAt))) {
                $lastActivityAt = $activityAt;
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

    protected function newestScore(mixed $redis, string $key): ?Carbon
    {
        $entries = $this->scoredEntries($redis->zrange($key, -1, -1, true));
        $newest = null;

        foreach ($entries as [, $score]) {
            $newest = $this->timestampToCarbon($score);

            break;
        }

        return $newest;
    }

    public function failedJobs(?int $limit = null): array
    {
        return array_map(
            fn (object|array $record): FailedJobInfo => $this->parseFailedRecord($record),
            $this->failedRecords($limit),
        );
    }

    /**
     * Last index for LRANGE / ZRANGE, which are inclusive; -1 reads to the end.
     */
    protected function rangeEnd(?int $limit): int
    {
        return $limit !== null && $limit > 0 ? $limit - 1 : -1;
    }

    public function stuckJobsCount(int $thresholdHours): int
    {
        // Reserved entries are scored by when the reservation expires, so a job
        // reserved before the threshold has a score up to retry_after later.
        $threshold = now()->subHours($thresholdHours)->timestamp + $this->retryAfter();
        $count = 0;

        foreach ($this->knownQueues() as $queue) {
            $key = $this->getQueueKey($queue) . ':reserved';
            $count += $this->redis()->zcount($key, 0, $threshold);
        }

        return $count;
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

        $payload = $this->resetAttempts((string) $this->failedJobValue($job, 'payload', ''));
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

    protected function monitoredQueueConnection(): string
    {
        return $this->queueConnection;
    }

    /**
     * How long a reservation lasts. Laravel scores the reserved set with the
     * moment the reservation expires, now plus retry_after, rather than the
     * moment the job was taken, so reading the score as the reservation time
     * put it in the future.
     */
    protected function retryAfter(): int
    {
        $retryAfter = config("queue.connections.{$this->queueConnection}.retry_after");

        return is_numeric($retryAfter) ? max(0, (int) $retryAfter) : 60;
    }

    protected function reservedAtFromScore(mixed $score): ?Carbon
    {
        return $this->timestampToCarbon($score)?->subSeconds($this->retryAfter());
    }

    protected function redis(): Connection
    {
        if (! $this->redis instanceof RedisFactory) {
            throw new RuntimeException('Redis queue monitoring requires a Laravel Redis connection.');
        }

        return $this->redis->connection($this->connection);
    }

    protected function getQueueKey(string $queue): string
    {
        return 'queues:'.$queue;
    }

    protected function configuredQueues(): array
    {
        $queues = config('filament-queue-monitor.redis.queues', []);

        if (is_string($queues)) {
            $queues = array_values(array_filter(
                array_map('trim', explode(',', $queues)),
                fn (string $queue): bool => $queue !== '',
            ));
        }

        return array_values(array_unique(array_filter(
            (array) $queues,
            fn (mixed $queue): bool => is_string($queue) && $queue !== '',
        )));
    }

    /**
     * Explicitly configured queues plus any discovered from redis, so that
     * every reader (stats, stuck jobs) sees the same set as getQueues().
     *
     * @return list<string>
     */
    protected function knownQueues(): array
    {
        $names = [];

        foreach ($this->configuredQueues() as $queue) {
            $names[$queue] = true;
        }

        foreach ($this->scanQueueKeys() as $queue) {
            $names[$queue] = true;
        }

        return array_keys($names);
    }

    protected function scanQueueKeys(): array
    {
        $redis = $this->redis();
        $cursor = null;
        $queues = [];

        do {
            $result = $this->scan($redis, $cursor);

            if ($result === false) {
                break;
            }

            if (is_array($result) && array_key_exists(0, $result) && array_key_exists(1, $result)) {
                [$nextCursor, $keys] = $result;
            } elseif (is_array($result)) {
                $nextCursor = 0;
                $keys = $result;
            } else {
                break;
            }

            foreach ((array) $keys as $physicalKey) {
                if (! is_string($physicalKey)) {
                    continue;
                }

                $queue = $this->queueNameFromPhysicalKey($physicalKey);

                if ($queue !== null) {
                    $queues[$queue] = true;
                }
            }

            if ($nextCursor === null) {
                break;
            }

            $cursor = $nextCursor;
        } while ((string) $cursor !== '0');

        return array_keys($queues);
    }

    protected function scan(Connection $redis, mixed &$cursor): mixed
    {
        return $redis->scan($cursor, [
            'match' => $this->redisPrefix().'queues:*',
            'count' => 100,
        ]);
    }

    protected function queueNameFromPhysicalKey(string $physicalKey): ?string
    {
        $prefix = $this->redisPrefix();
        $logicalKey = $prefix !== '' && str_starts_with($physicalKey, $prefix)
            ? substr($physicalKey, strlen($prefix))
            : $physicalKey;

        if (! str_starts_with($logicalKey, 'queues:')) {
            return null;
        }

        $name = substr($logicalKey, strlen('queues:'));

        if ($name === '' || in_array($name, ['delayed', 'reserved', 'notify'], true)) {
            return null;
        }

        foreach (['delayed', 'reserved', 'notify'] as $suffix) {
            $suffix = ':'.$suffix;

            if (str_ends_with($name, $suffix)) {
                $name = substr($name, 0, -strlen($suffix));

                break;
            }
        }

        return $name === '' ? null : $name;
    }

    protected function redisPrefix(): string
    {
        $connections = config('database.redis', []);
        $connection = $connections[$this->connection] ?? [];

        return (string) ($connection['prefix'] ?? $connections['options']['prefix'] ?? '');
    }

    protected function parseJob(string $payload, string $queue): JobInfo
    {
        $data = $this->safeJsonDecode($payload);
        $jobData = is_array($data['data'] ?? null) ? $data['data'] : [];
        $command = is_string($jobData['commandName'] ?? null) ? $jobData['commandName'] : null;
        $displayName = is_string($data['displayName'] ?? null) ? $data['displayName'] : null;
        $jobName = is_string($data['job'] ?? null) ? $data['job'] : null;
        $id = is_scalar($data['id'] ?? null) ? (string) $data['id'] : '';
        $uuidValue = $data['uuid'] ?? null;
        $uuid = is_scalar($uuidValue) ? (string) $uuidValue : null;

        $queueName = is_scalar($data['queue'] ?? null) ? (string) $data['queue'] : $queue;
        $attempts = is_scalar($data['attempts'] ?? null) ? (int) $data['attempts'] : 0;

        return new JobInfo(
            id: $id,
            uuid: $uuid,
            queue: $queueName,
            job: $displayName ?? $jobName ?? $command ?? 'Unknown',
            attempts: $attempts,
            createdAt: $this->timestampToCarbon($data['createdAt'] ?? $data['pushedAt'] ?? null),
            availableAt: $this->timestampToCarbon($data['availableAt'] ?? null),
            payload: $payload,
        );
    }

    protected function parseFailedRecord(object|array $record): FailedJobInfo
    {
        $id = $this->failedJobValue($record, 'id');
        $uuid = $this->failedJobValue($record, 'uuid');

        return new FailedJobInfo(
            id: is_scalar($id) ? (string) $id : null,
            uuid: is_scalar($uuid) ? (string) $uuid : null,
            connection: $this->failedStringValue($record, 'connection'),
            queue: $this->failedStringValue($record, 'queue'),
            payload: $this->failedStringValue($record, 'payload'),
            exception: $this->failedStringValue($record, 'exception'),
            failedAt: $this->timestampToCarbon($this->failedJobValue($record, 'failed_at')),
        );
    }

    protected function scoredEntries(mixed $entries): array
    {
        if (! is_array($entries)) {
            return [];
        }

        if (array_is_list($entries)) {
            $result = [];

            for ($index = 0, $count = count($entries); $index + 1 < $count; $index += 2) {
                $result[] = [(string) $entries[$index], $entries[$index + 1]];
            }

            return $result;
        }

        $result = [];

        foreach ($entries as $payload => $score) {
            $result[] = [(string) $payload, $score];
        }

        return $result;
    }

    protected function safeJsonDecode(string $payload): array
    {
        if ($payload === '') {
            return [];
        }

        try {
            $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    protected function timestampToCarbon(mixed $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value;
        }

        if (is_numeric($value)) {
            try {
                return Carbon::createFromTimestamp((int) $value);
            } catch (Throwable) {
                return null;
            }
        }

        if (is_string($value) && $value !== '') {
            try {
                return Carbon::parse($value);
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }
}

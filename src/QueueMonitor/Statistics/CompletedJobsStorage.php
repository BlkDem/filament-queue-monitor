<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\Statistics;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Per-run record of a job that completed.
 *
 * The queue backend deletes a job as soon as it has run, so without this table
 * a finished run is unrecoverable and only the per-minute aggregates in
 * MetricsStorage survive. Retention reuses the metrics retention setting.
 */
class CompletedJobsStorage
{
    use PrunesInChunks;

    protected string $table;

    protected ?bool $cachedTableExists = null;

    protected ?float $tableCheckedAt = null;

    public function __construct()
    {
        $this->table = (string) config('filament-queue-monitor.metrics.table_completed_jobs', 'queue_monitor_completed_jobs');
    }

    public function isEnabled(): bool
    {
        $enabled = config('filament-queue-monitor.enabled', true);

        if (is_string($enabled)) {
            return ! in_array(strtolower($enabled), ['0', 'false', 'no', 'off'], true);
        }

        return (bool) $enabled;
    }

    public function getTable(): string
    {
        return $this->table;
    }

    /**
     * The payload is the expensive part of a run row: about 5 KB each, so a
     * busy application mirrors its whole queue volume into the database. The
     * run itself is still recorded when this is off, only the payload is
     * dropped, which is what the run pages fall back to.
     */
    public function storesPayload(): bool
    {
        $enabled = config('filament-queue-monitor.metrics.store_payload', false);

        if (is_string($enabled)) {
            return ! in_array(strtolower($enabled), ['0', 'false', 'no', 'off'], true);
        }

        return (bool) $enabled;
    }

    /**
     * Whether a completed run of this job class gets a row of its own. The
     * aggregate metrics do not go through here and count every job.
     */
    public function recordsJob(string $job): bool
    {
        $enabled = config('filament-queue-monitor.metrics.record_completed_jobs', true);

        if (is_string($enabled) && in_array(strtolower($enabled), ['0', 'false', 'no', 'off'], true)) {
            return false;
        }

        if (! $enabled) {
            return false;
        }

        foreach ($this->exceptPatterns() as $pattern) {
            if (Str::is($pattern, $job) || Str::is($pattern, class_basename($job))) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<string>
     */
    protected function exceptPatterns(): array
    {
        $except = config('filament-queue-monitor.metrics.completed_jobs_except', []);

        if (is_string($except)) {
            $except = explode(',', $except);
        }

        $patterns = [];

        foreach ((array) $except as $pattern) {
            if (is_string($pattern) && trim($pattern) !== '') {
                // A leading backslash is how a class name is often written,
                // and never how the worker reports one.
                $patterns[] = ltrim(trim($pattern), '\\');
            }
        }

        return $patterns;
    }

    public function tableExists(): bool
    {
        // These are singletons, so in a queue worker the answer lives as long
        // as the worker. A table that exists stays cached; a missing one is
        // asked again after a minute, so a migration run after the workers
        // started is picked up without restarting them.
        if ($this->cachedTableExists === false && $this->tableCheckedAt !== null
            && microtime(true) - $this->tableCheckedAt >= 60) {
            $this->cachedTableExists = null;
        }

        if ($this->cachedTableExists === null) {
            $this->cachedTableExists = Schema::hasTable($this->table);
            $this->tableCheckedAt = microtime(true);
        }

        return $this->cachedTableExists;
    }

    public function record(
        string $connection,
        string $queue,
        string $job,
        ?string $uuid = null,
        ?float $runtime = null,
        ?Carbon $finishedAt = null,
        ?string $payload = null,
    ): void {
        if (! $this->isEnabled() || ! $this->recordsJob($job) || ! $this->tableExists()) {
            return;
        }

        $now = now();

        DB::table($this->table)->insert([
            'connection' => $connection,
            'queue' => $queue !== '' ? $queue : 'default',
            'job' => $job !== '' ? $job : 'unknown',
            'uuid' => $uuid,
            'payload' => $this->storesPayload() ? $payload : null,
            'runtime' => $runtime,
            'finished_at' => $finishedAt?->toDateTimeString() ?? $now->toDateTimeString(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function prune(?int $retentionDays = null): int
    {
        if (! $this->tableExists()) {
            return 0;
        }

        $retentionDays = max(0, $retentionDays ?? config('filament-queue-monitor.metrics.retention_days', 30));

        if ($retentionDays === 0) {
            return 0;
        }

        $cutoff = now()->subDays($retentionDays);

        return $this->deleteInChunks(fn () => DB::table($this->table)->where('finished_at', '<', $cutoff));
    }
}

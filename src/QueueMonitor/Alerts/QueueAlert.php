<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts;

use BlkDem\FilamentQueueMonitor\Support\Trans;

/**
 * One problem found by a check. Kept as plain values so it can be stored
 * between runs and handed to listeners without dragging a driver along.
 */
class QueueAlert
{
    public const WAIT = 'wait';

    public const BACKLOG = 'backlog';

    public const STUCK = 'stuck';

    public const FAILED = 'failed';

    /**
     * @param  int  $value  seconds for a wait, a count otherwise
     * @param  int  $threshold  same unit as the value; hours for stuck jobs
     * @param  array<string, int>  $jobs  failed jobs per class, for FAILED
     */
    public function __construct(
        public readonly string $type,
        public readonly ?string $queue,
        public readonly int $value,
        public readonly int $threshold,
        public readonly array $jobs = [],
    ) {}

    /**
     * What makes two checks report the same problem, so it is announced once
     * and its end can be noticed.
     */
    public function key(): string
    {
        return $this->type.':'.($this->queue ?? '*');
    }

    /**
     * New failures are events, not a state: there is nothing to see resolve.
     */
    public function canResolve(): bool
    {
        return $this->type !== self::FAILED;
    }

    public function describe(): string
    {
        return match ($this->type) {
            self::WAIT => Trans::get('alerts.lines.wait', [
                'queue' => $this->queue,
                'wait' => Trans::waitFor($this->value),
                'threshold' => Trans::waitFor($this->threshold),
            ]),
            self::BACKLOG => Trans::get('alerts.lines.backlog', [
                'queue' => $this->queue,
                'count' => $this->value,
                'threshold' => $this->threshold,
            ]),
            self::STUCK => Trans::get('alerts.lines.stuck', [
                'count' => $this->value,
                'hours' => $this->threshold,
            ]),
            self::FAILED => Trans::get('alerts.lines.failed', ['count' => $this->value]),
            default => $this->key(),
        };
    }

    public function describeResolved(): string
    {
        return match ($this->type) {
            self::WAIT, self::BACKLOG => Trans::get('alerts.resolved_lines.queue', ['queue' => $this->queue]),
            self::STUCK => Trans::get('alerts.resolved_lines.stuck'),
            default => $this->key(),
        };
    }

    /**
     * @return array{type: string, queue: ?string, value: int, threshold: int, jobs: array<string, int>}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'queue' => $this->queue,
            'value' => $this->value,
            'threshold' => $this->threshold,
            'jobs' => $this->jobs,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            type: (string) ($data['type'] ?? ''),
            queue: isset($data['queue']) ? (string) $data['queue'] : null,
            value: (int) ($data['value'] ?? 0),
            threshold: (int) ($data['threshold'] ?? 0),
            jobs: is_array($data['jobs'] ?? null) ? $data['jobs'] : [],
        );
    }
}

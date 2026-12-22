<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * What earlier checks already reported, kept in the cache: the problems that
 * were announced and are not over yet, when each was last announced, and how
 * far the failed jobs have been read.
 */
class AlertState
{
    protected const PREFIX = 'filament-queue-monitor:alerts:';

    /**
     * Long enough to outlive any cooldown and a weekend of a stopped
     * scheduler, short enough that a removed queue is eventually forgotten.
     */
    protected const TTL_SECONDS = 7 * 24 * 3600;

    protected function cache(): Repository
    {
        $store = config('filament-queue-monitor.alerts.cache_store');

        return Cache::store(is_string($store) && $store !== '' ? $store : null);
    }

    /**
     * @return array<string, QueueAlert>
     */
    public function active(): array
    {
        $stored = $this->cache()->get(self::PREFIX.'active', []);
        $active = [];

        foreach (is_array($stored) ? $stored : [] as $key => $data) {
            if (is_string($key) && is_array($data)) {
                $active[$key] = QueueAlert::fromArray($data);
            }
        }

        return $active;
    }

    /**
     * @param  array<string, QueueAlert>  $alerts
     */
    public function setActive(array $alerts): void
    {
        $this->cache()->put(
            self::PREFIX.'active',
            array_map(fn (QueueAlert $alert): array => $alert->toArray(), $alerts),
            self::TTL_SECONDS,
        );
    }

    public function lastNotifiedAt(string $key): ?int
    {
        $at = $this->cache()->get(self::PREFIX.'notified:'.md5($key));

        return is_numeric($at) ? (int) $at : null;
    }

    public function markNotified(string $key, int $at): void
    {
        $this->cache()->put(self::PREFIX.'notified:'.md5($key), $at, self::TTL_SECONDS);
    }

    /**
     * @return array{at: int, ids: list<string>}|null
     */
    public function failureMarker(): ?array
    {
        $marker = $this->cache()->get(self::PREFIX.'failed_marker');

        if (! is_array($marker) || ! isset($marker['at'])) {
            return null;
        }

        return [
            'at' => (int) $marker['at'],
            'ids' => array_values(array_map('strval', (array) ($marker['ids'] ?? []))),
        ];
    }

    /**
     * @param  array{at: int, ids: list<string>}  $marker
     */
    public function setFailureMarker(array $marker): void
    {
        $this->cache()->put(self::PREFIX.'failed_marker', $marker, self::TTL_SECONDS);
    }
}

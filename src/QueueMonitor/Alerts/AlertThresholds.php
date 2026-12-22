<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts;

/**
 * The limits for one queue: the defaults, overridden per queue.
 *
 * Per-queue overrides come either as an array in the config file,
 *   'queues' => ['emails' => ['max_wait_minutes' => 5, 'max_pending' => 200]],
 * or, so an app need not publish the config, as an env string of wait limits
 * in minutes: "emails=5,reports=60". Zero turns a limit off for that queue.
 */
class AlertThresholds
{
    public function __construct(
        public readonly ?int $maxWaitMinutes,
        public readonly ?int $maxPending,
    ) {}

    public static function forQueue(string $queue): self
    {
        $maxWait = self::limit(config('filament-queue-monitor.alerts.max_wait_minutes', 10));
        $maxPending = self::limit(config('filament-queue-monitor.alerts.max_pending'));

        $override = self::overrides()[$queue] ?? null;

        if (is_array($override)) {
            if (array_key_exists('max_wait_minutes', $override)) {
                $maxWait = self::limit($override['max_wait_minutes']);
            }

            if (array_key_exists('max_pending', $override)) {
                $maxPending = self::limit($override['max_pending']);
            }
        }

        return new self($maxWait, $maxPending);
    }

    /**
     * @return array<string, array{max_wait_minutes?: mixed, max_pending?: mixed}>
     */
    public static function overrides(): array
    {
        $queues = config('filament-queue-monitor.alerts.queues', []);

        if (is_string($queues)) {
            $parsed = [];

            foreach (explode(',', $queues) as $pair) {
                [$name, $minutes] = array_pad(array_map('trim', explode('=', $pair, 2)), 2, null);

                if ($name !== null && $name !== '' && $minutes !== null) {
                    $parsed[$name] = ['max_wait_minutes' => $minutes];
                }
            }

            return $parsed;
        }

        $overrides = [];

        foreach ((array) $queues as $name => $limits) {
            if (! is_string($name) || $name === '') {
                continue;
            }

            // A bare number is a wait limit, the same as the env form.
            $overrides[$name] = is_array($limits) ? $limits : ['max_wait_minutes' => $limits];
        }

        return $overrides;
    }

    /**
     * Null, an empty string, zero, "off" and anything that is not a number
     * all mean the same: no limit.
     */
    protected static function limit(mixed $value): ?int
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        if (! is_numeric($value)) {
            return null;
        }

        $value = (int) $value;

        return $value > 0 ? $value : null;
    }
}

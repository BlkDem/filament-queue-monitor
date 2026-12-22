<?php

namespace BlkDem\FilamentQueueMonitor\Support;

class Trans
{
    public const NAMESPACE = 'blkdem/filament-queue-monitor';

    public const GROUP = 'queue_monitor';

    public static function get(string $key, array $replace = []): string
    {
        return (string) __(static::key($key), $replace);
    }

    protected static function choice(string $key, int|array|\Countable $number, array $replace = []): string
    {
        return (string) trans_choice(static::key($key), $number, $replace);
    }

    public static function navigationGroup(): string
    {
        $group = config('filament-queue-monitor.navigation.group');

        return is_string($group) && trim($group) !== ''
            ? $group
            : static::get('navigation.group');
    }

    public static function status(mixed $status): string
    {
        $status = (string) $status;

        if ($status === '') {
            return static::get('status.unknown');
        }

        $key = static::key("status.{$status}");
        $line = (string) __($key);

        return $line === $key ? $status : $line;
    }

    public static function delayedFor(?int $minutes): string
    {
        if ($minutes === null) {
            return static::get('common.empty_value');
        }

        if ($minutes >= 60) {
            $hours = (int) ceil($minutes / 60);

            return static::choice('delayed.hours', $hours, [
                'hours' => $hours,
                'minutes' => $minutes,
            ]);
        }

        return static::choice('delayed.minutes', $minutes, [
            'minutes' => $minutes,
            'hours' => 0,
        ]);
    }

    /**
     * A wait shown to the minute once it is long enough for seconds to stop
     * mattering, which is the point at which anyone is looking at it.
     */
    public static function waitFor(?int $seconds): string
    {
        if ($seconds === null) {
            return static::get('common.empty_value');
        }

        $seconds = max(0, $seconds);

        if ($seconds < 60) {
            return static::get('wait.seconds', ['seconds' => $seconds]);
        }

        $minutes = intdiv($seconds, 60);

        if ($minutes < 60) {
            return static::get('wait.minutes', ['minutes' => $minutes]);
        }

        return static::get('wait.hours', [
            'hours' => intdiv($minutes, 60),
            'minutes' => $minutes % 60,
        ]);
    }

    protected static function key(string $key): string
    {
        return static::NAMESPACE.'::'.static::GROUP.'.'.$key;
    }
}

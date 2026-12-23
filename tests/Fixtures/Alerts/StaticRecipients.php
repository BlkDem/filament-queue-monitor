<?php

namespace BlkDem\FilamentQueueMonitor\Tests\Fixtures\Alerts;

class StaticRecipients
{
    /** @var iterable<string> */
    public static iterable $addresses = [];

    public function __invoke(): iterable
    {
        return static::$addresses;
    }
}

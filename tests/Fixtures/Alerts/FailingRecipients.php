<?php

namespace BlkDem\FilamentQueueMonitor\Tests\Fixtures\Alerts;

class FailingRecipients
{
    public function __invoke(): iterable
    {
        throw new \RuntimeException('database is down');
    }
}

<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\Events;

use BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts\QueueAlert;

/**
 * Fired when problems that were announced are no longer found.
 */
class QueueAlertsResolved
{
    /**
     * @param  list<QueueAlert>  $alerts  as they were when last announced
     */
    public function __construct(public readonly array $alerts) {}
}

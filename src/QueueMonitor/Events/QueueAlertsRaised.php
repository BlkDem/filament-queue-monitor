<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\Events;

use BlkDem\FilamentQueueMonitor\QueueMonitor\Alerts\QueueAlert;

/**
 * Fired when a check announces problems, at the same moments the mail goes
 * out, so another channel can listen instead of or as well as mail.
 */
class QueueAlertsRaised
{
    /**
     * @param  list<QueueAlert>  $alerts
     */
    public function __construct(public readonly array $alerts) {}
}

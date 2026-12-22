<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\DTO;

class QueueStats
{
    public function __construct(
        public readonly int $pending = 0,
        public readonly int $processing = 0,
        public readonly int $delayed = 0,
        public readonly int $failed = 0,
        public readonly int $total = 0,
        // When the oldest job that is ready to run became available. Null
        // when nothing is waiting, or when the backend does not record it.
        public readonly ?\Illuminate\Support\Carbon $oldestPendingAt = null,
    ) {}

    /**
     * How long the oldest ready job has been waiting for a worker. This is
     * what shows a worker that has stopped: the count alone grows just as
     * much under a burst of new work.
     */
    public function oldestPendingWaitSeconds(): ?int
    {
        return $this->oldestPendingAt === null
            ? null
            : max(0, (int) $this->oldestPendingAt->diffInSeconds(now(), false));
    }
}

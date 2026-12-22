<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\DTO;

class QueueInfo
{
    public function __construct(
        public readonly string $name,
        public readonly int $pending = 0,
        public readonly int $processing = 0,
        public readonly int $delayed = 0,
        public readonly int $failed = 0,
        public readonly int $total = 0,
        public readonly ?\Illuminate\Support\Carbon $lastActivityAt = null,
        public readonly ?\Illuminate\Support\Carbon $oldestPendingAt = null,
    ) {}

    /**
     * See QueueStats::oldestPendingWaitSeconds().
     */
    public function oldestPendingWaitSeconds(): ?int
    {
        return $this->oldestPendingAt === null
            ? null
            : max(0, (int) $this->oldestPendingAt->diffInSeconds(now(), false));
    }
}

<?php

namespace BlkDem\FilamentQueueMonitor\QueueMonitor\Statistics;

use Illuminate\Database\Query\Builder;

trait PrunesInChunks
{
    /**
     * Deletes by id in chunks rather than with one statement: a single delete
     * over a month of rows holds its locks for the whole run, and the queue
     * workers write to the same table on every job. Selecting the ids first
     * keeps it portable, since a delete with a limit is not.
     *
     * @param  callable(): Builder  $query  a fresh query for the rows to delete
     */
    protected function deleteInChunks(callable $query): int
    {
        $chunk = max(1, (int) config('filament-queue-monitor.metrics.prune_chunk_size', 5000));
        $deleted = 0;

        do {
            $ids = $query()->orderBy('id')->limit($chunk)->pluck('id')->all();

            if ($ids === []) {
                break;
            }

            $deleted += $query()->whereIn('id', $ids)->delete();
        } while (count($ids) === $chunk);

        return $deleted;
    }
}

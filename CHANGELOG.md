# Changelog

All notable changes are documented here. Versions follow Semantic Versioning;
see [RELEASING.md](RELEASING.md).

## [Unreleased]

## [0.4.0] - 2026-12-23

### Added

- `alerts.recipients` (`QUEUE_MONITOR_ALERTS_RECIPIENTS`): an invokable class
  that returns more alert addresses, looked up at each check, for recipients
  kept in the application's database such as the users holding a role. They are
  added to `mail_to`, duplicates dropped; if the class fails, the error is
  reported and `mail_to` is still used.

## [0.3.0] - 2026-12-22

### Changed

- The widgets no longer appear on the panel's main dashboard. The plugin
  registered them with `->widgets()`, which shows them to everyone who opens
  the panel; they are now registered as Livewire components only, for the
  monitor's own dashboard. `FilamentQueueMonitorPlugin::make()->dashboardWidgets()`
  restores the old behaviour.

### Fixed

- On Laravel 10 the activity and job breakdown widgets never refreshed: their
  polling attribute rendered as `wire:poll.10s="wire:poll.10s"`, which
  Livewire took for a method name and failed to evaluate on every poll.

## [0.2.1] - 2026-12-22

### Fixed

- On Filament 3 every monitor page lost its layout: the heading came out as
  plain text with no padding, and a wide table pushed the page under the
  sidebar. Filament 3 styles its page and header with utility classes, not the
  `fi-*` classes the shell relied on, which only Filament 4 styles. The shell
  now repeats Filament 3's own page markup there, and the queue page's stat
  cards carry Filament 3's stat utilities.
- Sorting, filters and paging stopped working after the first interaction on
  pages with a top-level Blade `@if` in their shell: Livewire's comment markers
  became the component root. The shell keeps one root element.
- The failed jobs list shows the error first, as its first line without the
  file path, and hides the raw payload by default: the payload took the width
  and pushed the error, the time and the actions off the screen. The job id is
  shown once when it is the uuid.

- A panel that declares its navigation groups as `NavigationGroup` objects
  threw a TypeError while building the sidebar: the plugin added its group as
  a string, and Filament sorts every group by the type of the first. The group
  is now added in `boot()`, after the host's own, as the same type as theirs,
  and not at all if the host already declares one with the same label. That
  also keeps it from going ahead of every group listed after `->plugins()`.

## [0.2.0] - 2026-12-22

### Added

- Alerts: `queue-monitor:check`, scheduled every minute when
  `QUEUE_MONITOR_ALERTS_ENABLED=true`, mails when a queue's oldest ready job
  has waited past its limit, a queue holds more ready jobs than its limit,
  jobs are stuck, or jobs failed since the last check. Limits can be set per
  queue. A persisting problem is announced again after a cooldown, and its end
  is announced too. `QueueAlertsRaised` and `QueueAlertsResolved` events are
  fired for other channels.
- How long the oldest ready job has waited, per queue: on the queues list, the
  queue page, and the dashboard's pending card. `QueueStats` and `QueueInfo`
  gain `oldestPendingAt` and `oldestPendingWaitSeconds()`.
- `QUEUE_MONITOR_COMPLETED_JOBS_EXCEPT` leaves job classes out of the per-run
  records, and `QUEUE_MONITOR_COMPLETED_JOBS_ENABLED=false` turns them off;
  the per-minute metrics still count every job.

### Changed

- Pruning deletes in chunks of `QUEUE_MONITOR_PRUNE_CHUNK_SIZE` rows (5000)
  instead of one statement.

## [0.1.1] - 2026-10-22

### Fixed

- On Laravel 12 the failed jobs list keyed records by their numeric id while
  the `database-uuids` failer looks them up by uuid, so viewing, retrying and
  deleting a failed job from the list failed: the page returned 404 and the
  actions did nothing.
- On Laravel 10 and 11 the failed jobs list read the whole `failed_jobs` table
  instead of applying `list_limit` in SQL.

## [0.1.0] - 2026-10-22

### Fixed

- Installation failed on Laravel 10: the metrics migration used
  `float(precision: ...)`, a Laravel 11 signature. Runtime columns are now
  `double`, which also stops Laravel 10 on MySQL rounding run times to 0.01 s.
- On Filament 3 the activity and job breakdown widgets used a Filament 4 only
  class, so the panel dashboard and the monitor dashboard returned a 500.
- The minimum Laravel 10 version is now 10.43, the first with
  `Schema::hasIndex()`, which the migrations use.

- Metric writes can no longer affect the job being monitored. A failed write
  from `JobProcessed` raised `JobExceptionOccurred` for a job that had
  succeeded, skipped later listeners and could stop the worker on a lost
  connection; a failing schema check on `JobProcessing` released or failed the
  job before it ran. Writes are now reported and dropped.
- Runtime averages on MySQL/MariaDB were weighted by the already-incremented
  counts (two runs of 10 s and 20 s averaged 13.3 s).
- Metric writes failed on MySQL connections with `use_upsert_alias` enabled
  (ambiguous column names).
- The metrics migrations failed on MySQL with utf8mb4: the four-column unique
  index needed 4080 bytes against a 3072 byte limit. Key columns are now sized,
  and existing MySQL tables are narrowed before the index is created.
- Widgets were shown on Filament's default dashboard to every panel user,
  ignoring `authorize`.
- List pages, failed jobs and the activity widget read whole queues and the
  whole `failed_jobs` table into memory on every poll. Reads are now bounded
  by `list_limit` and memoised per request.
- `QUEUE_MONITOR_DRIVER` set to a queue connection name was honoured by access
  checks but not by the drivers, pages and widgets.
- The Redis driver defaulted to the `default` Redis connection instead of the
  queue's own.
- Redis reservation times were shown `retry_after` seconds in the future, and
  stuck-job counts were off by the same amount.
- Retrying a failed job unserialized every class in its command; only the
  command class is now built.
- A metrics table migrated after workers started was never written to until
  the workers restarted.
- Jobs on the `sync` connection are no longer recorded.

- Parse database queue timestamps as Unix timestamps, including string values.
- Handle an empty configured database queue list safely.
- Scope database failure counts to the monitored queue connection.
- Accept array records from failed-job providers.
- Invalidate failed-job and queue caches after retrying or deleting failures.
- Avoid retry errors for malformed serialized command payloads.
- Honor string false values in the monitoring master switch.
- Preserve metrics when retention is zero, consistently with completed runs.
- Recognize legacy truncated metrics indexes during the job-column migration.
- Correct installation package name and table configuration documentation.
- Make test route registration and icon rendering compatible with Filament 4.

### Added

- Widget rendering tests through Livewire with the Filament providers loaded.

- `authorize_actions` / `QUEUE_MONITOR_AUTHORIZE_ACTIONS` for retry and delete.
- `list_limit` / `QUEUE_MONITOR_LIST_LIMIT`, with a notice when a list is cut.
- MySQL and Redis services in CI; MySQL-only tests run when
  `QUEUE_MONITOR_TEST_MYSQL_HOST` is set.

- Regression coverage for the audit findings.
- CI compatibility matrix for Laravel 10–12 and Filament 3–4, plus a separate
  security audit against freshly resolved current dependencies.
- Testbench 10 support to test Laravel 12.
- Release policy, changelog and distribution export exclusions.

### Changed

- `store_payload` now defaults to `false`. Set `QUEUE_MONITOR_STORE_PAYLOAD=true`
  to keep payloads on completed runs.
- `QueueMonitorDriver` list methods take an optional `?int $limit`;
  `failedJobs()` takes one too. Custom implementations must add the parameter.
- The test suite uses Redis database 15 (`QUEUE_MONITOR_TEST_REDIS_DB`) and
  flushes it; it no longer flushes database 0.

### Upgrade notes

- Set table names before migrating. Editing configuration does not rename tables.
- Migration index fixes apply when migrations execute; installations that already
  ran the job-column migration should inspect legacy indexes (see `AUDIT.md`).
- Updating this library does not update the application's framework lock file.
  Resolve security updates in the consuming application as well.

[Unreleased]: https://github.com/BlkDem/filament-queue-monitor/compare/v0.4.0...HEAD
[0.4.0]: https://github.com/BlkDem/filament-queue-monitor/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/BlkDem/filament-queue-monitor/compare/v0.2.1...v0.3.0
[0.2.1]: https://github.com/BlkDem/filament-queue-monitor/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/BlkDem/filament-queue-monitor/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/BlkDem/filament-queue-monitor/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/BlkDem/filament-queue-monitor/releases/tag/v0.1.0

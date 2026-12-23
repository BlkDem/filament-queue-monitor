<?php

return [

    'enabled' => env('QUEUE_MONITOR_ENABLED', true),

    'driver' => env('QUEUE_MONITOR_DRIVER'),

    'refresh_interval' => env('QUEUE_MONITOR_REFRESH_INTERVAL', 10),

    // The most jobs a list page loads per queue and in total. Lists are
    // searched and sorted in memory, so this caps what a backlog costs.
    'list_limit' => env('QUEUE_MONITOR_LIST_LIMIT', 1000),

    'metrics' => [
        'enabled' => env('QUEUE_MONITOR_METRICS_ENABLED', true),
        'table' => env('QUEUE_MONITOR_METRICS_TABLE', 'queue_monitor_metrics'),
        'table_completed_jobs' => env('QUEUE_MONITOR_COMPLETED_JOBS_TABLE', 'queue_monitor_completed_jobs'),
        'retention_days' => env('QUEUE_MONITOR_METRICS_RETENTION_DAYS', 30),
        'refresh_interval' => env('QUEUE_MONITOR_METRICS_REFRESH_INTERVAL', 30),

        // Off by default. A payload holds the serialized command, so whatever
        // a job carries (tokens, personal data) would be copied into this
        // table and shown in the panel. It is also around 5 KB per run:
        // roughly 40 GB a month at ten thousand jobs an hour. The per-run rows
        // are kept either way; this only adds the payload to them.
        'store_payload' => env('QUEUE_MONITOR_STORE_PAYLOAD', false),

        // A row per completed run is what the completed runs pages read. At
        // a hundred thousand jobs a day that is millions of rows a month, so
        // it can be turned off, or skipped for the busy job classes only.
        // The per-minute metrics above are kept either way.
        'record_completed_jobs' => env('QUEUE_MONITOR_COMPLETED_JOBS_ENABLED', true),

        // Job classes left out of the completed runs: a comma-separated list
        // or an array of class names, short names or wildcards, e.g.
        // "App\Jobs\RecalculateStock,*Aggregates*".
        'completed_jobs_except' => env('QUEUE_MONITOR_COMPLETED_JOBS_EXCEPT', []),

        // Rows removed per delete when pruning. One delete over a large table
        // holds locks for as long as it runs.
        'prune_chunk_size' => env('QUEUE_MONITOR_PRUNE_CHUNK_SIZE', 5000),

        // Runs queue-monitor:prune daily. The completed jobs table keeps full
        // job payloads, so without this it only grows. Turn this off if you
        // schedule the command yourself, or you will run it twice.
        'auto_prune' => env('QUEUE_MONITOR_AUTO_PRUNE', true),
    ],

    'navigation' => [
        'enabled' => env('QUEUE_MONITOR_NAV_ENABLED', true),
        'group' => env('QUEUE_MONITOR_NAV_GROUP'),
        'sort' => env('QUEUE_MONITOR_NAV_SORT', 0),
    ],

    'authorize' => env('QUEUE_MONITOR_AUTHORIZE', false),

    // Who may retry or delete failed jobs. Same values as authorize: a bool or
    // a Gate ability. Unset, anyone allowed to see the pages may also act.
    'authorize_actions' => env('QUEUE_MONITOR_AUTHORIZE_ACTIONS'),

    'failed_jobs' => [
        'table' => env('QUEUE_MONITOR_FAILED_JOBS_TABLE', 'failed_jobs'),
        'database' => env('QUEUE_MONITOR_FAILED_JOBS_DATABASE', null),
    ],

    'stuck_jobs' => [
        'threshold_hours' => env('QUEUE_MONITOR_STUCK_JOBS_THRESHOLD_HOURS', 12),
    ],

    // A check every minute that mails when a queue stops moving. Off until
    // enabled. The mail is sent straight away, not queued, since the queues
    // are what it reports on. QueueAlertsRaised and QueueAlertsResolved are
    // fired as well, for any other channel.
    'alerts' => [
        'enabled' => env('QUEUE_MONITOR_ALERTS_ENABLED', false),

        // Schedule queue-monitor:check every minute. Turn off to schedule it
        // yourself.
        'schedule' => env('QUEUE_MONITOR_ALERTS_SCHEDULE', true),

        // Comma-separated addresses, or an array. Empty sends no mail; the
        // events are still fired.
        'mail_to' => env('QUEUE_MONITOR_ALERTS_MAIL_TO'),

        // A class whose __invoke() returns more addresses (an iterable of
        // strings), resolved from the container at each check: for example the
        // users holding some role. They are added to mail_to. A class name is
        // used rather than a closure so the config can still be cached.
        'recipients' => env('QUEUE_MONITOR_ALERTS_RECIPIENTS'),

        // A problem that persists is announced again after this long.
        'cooldown_minutes' => env('QUEUE_MONITOR_ALERTS_COOLDOWN_MINUTES', 30),

        // Also mail when announced problems are over.
        'notify_resolved' => env('QUEUE_MONITOR_ALERTS_NOTIFY_RESOLVED', true),

        // How long the oldest ready job may wait for a worker. This is what
        // catches a worker that has stopped. Empty or 0 is no limit.
        'max_wait_minutes' => env('QUEUE_MONITOR_ALERTS_MAX_WAIT_MINUTES', 10),

        // How many ready jobs a queue may hold. Empty or 0 is no limit.
        'max_pending' => env('QUEUE_MONITOR_ALERTS_MAX_PENDING'),

        // Per-queue limits. An array here, such as
        //   'emails' => ['max_wait_minutes' => 5, 'max_pending' => 200],
        // or an env string of wait limits in minutes: "emails=5,reports=60".
        // 0 turns a limit off for that queue.
        'queues' => env('QUEUE_MONITOR_ALERTS_QUEUES', []),

        // Report jobs that failed since the last check.
        'failed_jobs' => env('QUEUE_MONITOR_ALERTS_FAILED_JOBS', true),

        // Report jobs held longer than stuck_jobs.threshold_hours.
        'stuck_jobs' => env('QUEUE_MONITOR_ALERTS_STUCK_JOBS', true),

        // Where what was already announced is remembered. Empty is the
        // default cache store.
        'cache_store' => env('QUEUE_MONITOR_ALERTS_CACHE_STORE'),

        // Link in the mail. Empty uses the monitor dashboard's URL.
        'url' => env('QUEUE_MONITOR_ALERTS_URL'),
    ],

    'redis' => [
        'connection' => env('QUEUE_MONITOR_REDIS_CONNECTION', null),
        'queues' => env('QUEUE_MONITOR_REDIS_QUEUES', []),
    ],

];

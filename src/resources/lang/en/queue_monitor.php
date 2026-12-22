<?php

return [

    'navigation' => [
        'group' => 'Queue Monitor',
        'label' => 'Queue Monitor',
        'queues' => 'Queues',
        'jobs' => 'Jobs',
        'delayed_jobs' => 'Delayed Jobs',
        'completed_jobs' => 'Completed Jobs',
        'failed_jobs' => 'Failed Jobs',
        'queue_details' => 'Queue Details',
        'failed_job' => 'Failed Job',
    ],

    'dashboard' => [
        'title' => 'Queue Monitor',
        'subtitle' => 'Live view of your queues and recent job activity.',
    ],

    'stats' => [
        'queues' => 'Queues',
        'pending' => 'Pending',
        'processing' => 'Processing',
        'delayed' => 'Delayed',
        'failed' => 'Failed',
        'stuck_jobs' => 'Stuck Jobs',
        'delayed_jobs' => 'Delayed Jobs',
        'failed_jobs' => 'Failed Jobs',
        'processed_last_hour' => 'Processed (Last Hour)',

        'description' => [
            'queues_breakdown' => 'Total queues: :total, idle: :inactive',
            'processing_count' => ':count processing',
            'oldest_wait' => 'Oldest has waited :wait',
            'awaiting_processing' => 'Awaiting processing',
            'currently_working' => 'Currently being worked on',
            'scheduled_later' => 'Scheduled for later',
            'failed_count' => 'Failed jobs',
            'stuck_jobs' => 'Stuck > :hours h (reserved_at)',
            'awaiting_delayed' => 'Jobs waiting to be processed',
            'has_failed' => 'Jobs that have failed',
            'processed_last_hour' => 'Jobs completed in the last hour',
        ],
    ],

    'queues' => [
        'title' => 'Queues',
        'search_placeholder' => 'Search queues...',
        'empty' => 'No queues found.',

        'columns' => [
            'queue' => 'Queue',
            'pending' => 'Pending',
            'processing' => 'Processing',
            'delayed' => 'Delayed',
            'failed' => 'Failed',
            'total' => 'Total',
            'last_activity' => 'Last Activity',
            'oldest_wait' => 'Oldest waiting',
        ],
    ],

    'queue_details' => [
        'title' => 'Queue Details: :name',
        'subheading' => 'Statistics for the selected queue',
        'section_statistics' => 'Statistics',
        'section_details' => 'Details',
        'last_activity' => 'Last Activity',
        'oldest_wait' => 'Oldest ready job waiting',
        'view_jobs' => 'View Queued Jobs',
        'not_available' => 'N/A',
    ],

    'jobs' => [
        'title' => 'Jobs',
        'job_class' => 'Job Class',
        'pushed_at' => 'Pushed At',
        'available_at' => 'Available At',
        'delayed_for' => 'Delayed For',
        'search_placeholder' => 'Search jobs...',
        'empty' => 'No jobs found.',
        'unknown' => 'Unknown',
    ],

    'delayed_jobs' => [
        'title' => 'Delayed Jobs',
    ],

    'completed_jobs' => [
        'title' => 'Completed Jobs',
        'subtitle' => 'Jobs that ran successfully, grouped by class over the selected period',
        'job' => 'Job Class',
        'processed' => 'Completed',
        'failed' => 'Failed',
        'avg_time' => 'Avg time',
        'max_time' => 'Max time',
        'last_activity' => 'Last activity',
        'period' => 'Period',
        'search_placeholder' => 'Search job classes...',
        'empty' => 'No completed jobs were recorded for this period.',
        'minute' => 'Minute',
        'detail_subtitle' => 'Activity of this job class, minute by minute',
        'detail_empty' => 'Nothing ran for this job class in the selected period.',
        'detail_search_placeholder' => 'Search queues...',
        'back' => 'Back to completed jobs',
        'breadcrumb_class' => 'By job class',
        'runs_heading' => 'Runs of :job',
        'runs_subtitle' => 'Individual executions at :minute',
        'breadcrumb_runs' => 'By minute',
        'run_heading' => 'Completed run',
        'run_details' => 'Run details',
        'run_details_subtitle' => 'Identity, timing and where it ran',
        'payload_subtitle' => 'Raw payload this job carried when it was queued',
        'back_to_runs' => 'Back to runs',
        'runs_table_missing' => 'Run the queue monitor migrations to start recording individual runs.',
        'runs_empty' => 'No individual runs were recorded for this job class in this minute.',
        'runs_search_placeholder' => 'Search job ids...',
        'back_to_class' => 'Back to job class',
        'uuid' => 'Job ID',
        'runtime' => 'Duration',
        'finished_at' => 'Finished at',
    ],

    'failed_jobs' => [
        'title' => 'Failed Jobs',
        'payload' => 'Payload',
        'exception' => 'Exception',
        'failed_at' => 'Failed At',
        'search_placeholder' => 'Search failed jobs...',
        'empty' => 'No failed jobs found.',
    ],

    'failed_job_detail' => [
        'back' => 'Back to Failed Jobs',
        'job_information' => 'Job information',
        'job_information_subtitle' => 'Details of the failed job record',
        'queue' => 'Queue',
        'connection' => 'Connection',
        'payload' => 'Payload',
        'payload_subtitle' => 'Original job payload',
        'no_payload' => 'No payload.',
        'error' => 'Error',
        'error_subtitle' => 'Exception thrown by the job',
        'unknown' => 'Unknown',
    ],

    'actions' => [
        'retry' => 'Retry',
        'retry_heading' => 'Retry Failed Job',
        'retry_description' => 'Are you sure you want to retry this failed job?',
        'delete' => 'Delete',
        'delete_heading' => 'Delete Failed Job',
        'delete_description' => 'Are you sure you want to delete this failed job? This action cannot be undone.',
        'retried_title' => 'Job Retried',
        'retried_body' => 'Failed job #:id has been retried.',
        'deleted_title' => 'Job Deleted',
        'deleted_body' => 'Failed job #:id has been deleted.',
    ],

    'filters' => [
        'pushed_at' => 'Pushed At',
        'available_at' => 'Available At',
        'failed_at' => 'Failed At',
        'from_pushed_at' => 'From Pushed At',
        'until_pushed_at' => 'Until Pushed At',
        'from_available_at' => 'From Available At',
        'until_available_at' => 'Until Available At',
        'from_failed_at' => 'From Failed At',
        'until_failed_at' => 'Until Failed At',
    ],

    'common' => [
        'id' => 'ID',
        'uuid' => 'UUID',
        'job' => 'Job',
        'queue' => 'Queue',
        'status' => 'Status',
        'attempts' => 'Attempts',
        'connection' => 'Connection',
        'empty_value' => '—',
        'list_truncated' => 'Only the first :limit entries are loaded. Search, filters and sorting apply to those; pick a queue to narrow the list.',
    ],

    'status' => [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'unknown' => 'Unknown',
        'delayed' => 'Delayed',
    ],

    'alerts' => [
        'lines' => [
            'wait' => 'Queue :queue: the oldest job has waited :wait (limit :threshold).',
            'backlog' => 'Queue :queue: :count jobs are waiting (limit :threshold).',
            'stuck' => ':count jobs have been processing for more than :hours h.',
            'failed' => 'New failed jobs: :count.',
            'failed_job' => ':job — :count',
        ],
        'resolved_lines' => [
            'queue' => 'Queue :queue is back to normal.',
            'stuck' => 'No jobs are stuck any more.',
        ],
        'mail' => [
            'subject' => 'Queue monitor, :app: problems found (:count)',
            'subject_resolved' => 'Queue monitor, :app: problems resolved',
            'greeting' => 'Queue problems',
            'greeting_resolved' => 'Queue problems resolved',
            'action' => 'Open the queue monitor',
        ],
    ],

    'wait' => [
        'seconds' => ':seconds s',
        'minutes' => ':minutes min',
        'hours' => ':hours h :minutes min',
    ],

    'delayed' => [
        'minutes' => ':minutes min|:minutes mins',
        'hours' => ':hours h',
    ],

    'activity' => [
        'heading' => 'Queue Activity',
        'description' => 'Current tasks in each queue — the same counts as the stats above',
        'running_since' => 'Running since',
        'queued' => 'Queued',
        'reserved_tooltip' => 'Reserved by a worker',
        'queued_tooltip' => 'Queued, ready to run',
        'empty_heading' => 'No active tasks',
        'empty_description' => 'No pending or processing jobs right now.',
    ],

    'breakdown' => [
        'heading' => 'Job Breakdown',
        'description' => 'Processed and failed jobs grouped by queue',
        'processed' => 'Processed',
        'failed' => 'Failed',
        'avg_time' => 'Avg time',
        'max_time' => 'Max time',
        'seconds' => ':seconds s',
        'total_processed' => 'Total processed',
        'total_failed' => 'Total failed',
        'empty_heading' => 'No job activity',
        'empty_description' => 'Nothing was processed or failed for the selected period.',
    ],

    'periods' => [
        'label' => 'Period',
        'hour' => 'Last hour',
        'today' => 'Today',
        '24h' => 'Last 24 hours',
        '7d' => 'Last 7 days',
    ],

    'polling' => [
        'label' => 'Polling',
        'default' => 'Default (:seconds s)',
        'default_off' => 'Default (off)',
        '5s' => '5 seconds',
        '10s' => '10 seconds',
        '30s' => '30 seconds',
        '60s' => '60 seconds',
        'off' => 'Off',
    ],

];

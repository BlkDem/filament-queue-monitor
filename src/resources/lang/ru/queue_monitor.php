<?php

return [

    'navigation' => [
        'group' => 'Монитор очередей',
        'label' => 'Монитор очередей',
        'queues' => 'Очереди',
        'jobs' => 'Задания',
        'delayed_jobs' => 'Отложенные задания',
        'completed_jobs' => 'Выполненные задания',
        'failed_jobs' => 'Неудачные задания',
        'queue_details' => 'Детали очереди',
        'failed_job' => 'Неудачное задание',
    ],

    'dashboard' => [
        'title' => 'Монитор очередей',
        'subtitle' => 'Просмотр очередей и активности заданий в реальном времени.',
    ],

    'stats' => [
        'queues' => 'Очереди',
        'pending' => 'В ожидании',
        'processing' => 'В обработке',
        'delayed' => 'Отложено',
        'failed' => 'Неудачные',
        'stuck_jobs' => 'Зависшие задания',
        'delayed_jobs' => 'Отложенные задания',
        'failed_jobs' => 'Неудачные задания',
        'processed_last_hour' => 'Выполнено за час',

        'description' => [
            'queues_breakdown' => 'Всего очередей: :total, неактивных: :inactive',
            'processing_count' => ':count в обработке',
            'oldest_wait' => 'Самое старое ждёт :wait',
            'awaiting_processing' => 'Ожидают обработки',
            'currently_working' => 'Сейчас обрабатываются',
            'scheduled_later' => 'Запланированы позже',
            'failed_count' => 'Неудачные задания',
            'stuck_jobs' => 'Зависли дольше :hours ч (reserved_at)',
            'awaiting_delayed' => 'Задания ожидают обработки',
            'has_failed' => 'Задания завершились с ошибкой',
            'processed_last_hour' => 'Задания выполнены за последний час',
        ],
    ],

    'queues' => [
        'title' => 'Очереди',
        'search_placeholder' => 'Поиск очередей...',
        'empty' => 'Очереди не найдены.',

        'columns' => [
            'queue' => 'Очередь',
            'pending' => 'В ожидании',
            'processing' => 'В обработке',
            'delayed' => 'Отложено',
            'failed' => 'Неудачные',
            'total' => 'Всего',
            'last_activity' => 'Последняя активность',
            'oldest_wait' => 'Ждёт самое старое',
        ],
    ],

    'queue_details' => [
        'title' => 'Детали очереди: :name',
        'subheading' => 'Статистика выбранной очереди',
        'section_statistics' => 'Статистика',
        'section_details' => 'Детали',
        'last_activity' => 'Последняя активность',
        'oldest_wait' => 'Самое старое готовое задание ждёт',
        'view_jobs' => 'Посмотреть задания очереди',
        'not_available' => 'Н/Д',
    ],

    'jobs' => [
        'title' => 'Задания',
        'job_class' => 'Класс задания',
        'pushed_at' => 'Добавлено',
        'available_at' => 'Доступно',
        'delayed_for' => 'Задержка',
        'search_placeholder' => 'Поиск заданий...',
        'empty' => 'Задания не найдены.',
        'unknown' => 'Неизвестно',
    ],

    'delayed_jobs' => [
        'title' => 'Отложенные задания',
    ],

    'completed_jobs' => [
        'title' => 'Выполненные задания',
        'subtitle' => 'Успешно выполненные задания по классам за выбранный период',
        'job' => 'Класс задания',
        'processed' => 'Выполнено',
        'failed' => 'Неудачно',
        'avg_time' => 'Среднее время',
        'max_time' => 'Макс. время',
        'last_activity' => 'Последняя активность',
        'period' => 'Период',
        'search_placeholder' => 'Поиск классов заданий...',
        'empty' => 'За выбранный период выполненных заданий не зафиксировано.',
        'minute' => 'Минута',
        'detail_subtitle' => 'Активность этого класса заданий по минутам',
        'detail_empty' => 'За выбранный период этот класс заданий не выполнялся.',
        'detail_search_placeholder' => 'Поиск очередей...',
        'back' => 'Назад к выполненным заданиям',
        'breadcrumb_class' => 'По классу задания',
        'runs_heading' => 'Запуски :job',
        'runs_subtitle' => 'Отдельные выполнения в :minute',
        'breadcrumb_runs' => 'По минутам',
        'run_heading' => 'Выполненный запуск',
        'run_details' => 'Детали запуска',
        'run_details_subtitle' => 'Идентификатор, время и очередь',
        'payload_subtitle' => 'Пейлоад, который задание имело при постановке в очередь',
        'back_to_runs' => 'Назад к запускам',
        'runs_table_missing' => 'Выполните миграции монитора очередей, чтобы начать записывать отдельные запуски.',
        'runs_empty' => 'За эту минуту отдельные запуски этого класса не зафиксированы.',
        'runs_search_placeholder' => 'Поиск идентификаторов...',
        'back_to_class' => 'Назад к классу задания',
        'uuid' => 'ID задания',
        'runtime' => 'Длительность',
        'finished_at' => 'Завершено',
    ],

    'failed_jobs' => [
        'title' => 'Неудачные задания',
        'payload' => 'Данные задания',
        'exception' => 'Исключение',
        'failed_at' => 'Время ошибки',
        'search_placeholder' => 'Поиск неудачных заданий...',
        'empty' => 'Неудачные задания не найдены.',
    ],

    'failed_job_detail' => [
        'back' => 'Назад к неудачным заданиям',
        'job_information' => 'Информация о задании',
        'job_information_subtitle' => 'Данные записи неудачного задания',
        'queue' => 'Очередь',
        'connection' => 'Подключение',
        'payload' => 'Данные задания',
        'payload_subtitle' => 'Исходные данные задания',
        'no_payload' => 'Данные задания отсутствуют.',
        'error' => 'Ошибка',
        'error_subtitle' => 'Исключение, возникшее при выполнении',
        'unknown' => 'Неизвестно',
    ],

    'actions' => [
        'retry' => 'Повторить',
        'retry_heading' => 'Повторить неудачное задание',
        'retry_description' => 'Вы уверены, что хотите повторить это неудачное задание?',
        'delete' => 'Удалить',
        'delete_heading' => 'Удалить неудачное задание',
        'delete_description' => 'Вы уверены, что хотите удалить это неудачное задание? Это действие необратимо.',
        'retried_title' => 'Задание повторено',
        'retried_body' => 'Неудачное задание #:id отправлено на повтор.',
        'deleted_title' => 'Задание удалено',
        'deleted_body' => 'Неудачное задание #:id удалено.',
    ],

    'filters' => [
        'pushed_at' => 'Добавлено',
        'available_at' => 'Доступно',
        'failed_at' => 'Время ошибки',
        'from_pushed_at' => 'С даты добавления',
        'until_pushed_at' => 'По дату добавления',
        'from_available_at' => 'С даты доступности',
        'until_available_at' => 'По дату доступности',
        'from_failed_at' => 'С даты ошибки',
        'until_failed_at' => 'По дату ошибки',
    ],

    'common' => [
        'id' => 'ID',
        'uuid' => 'UUID',
        'job' => 'Задание',
        'queue' => 'Очередь',
        'status' => 'Статус',
        'attempts' => 'Попытки',
        'connection' => 'Подключение',
        'empty_value' => '—',
        'list_truncated' => 'Загружены только первые :limit записей. Поиск, фильтры и сортировка применяются к ним; выберите очередь, чтобы сузить список.',
    ],

    'status' => [
        'pending' => 'В ожидании',
        'processing' => 'В обработке',
        'unknown' => 'Неизвестно',
        'delayed' => 'Отложено',
    ],

    'alerts' => [
        'lines' => [
            'wait' => 'Очередь :queue: самое старое задание ждёт :wait (порог :threshold).',
            'backlog' => 'Очередь :queue: в ожидании :count (порог :threshold).',
            'stuck' => 'Зависших заданий: :count (в обработке дольше :hours ч).',
            'failed' => 'Новых неудачных заданий: :count.',
            'failed_job' => ':job — :count',
        ],
        'resolved_lines' => [
            'queue' => 'Очередь :queue снова в норме.',
            'stuck' => 'Зависших заданий больше нет.',
        ],
        'mail' => [
            'subject' => 'Монитор очередей, :app: найдены проблемы (:count)',
            'subject_resolved' => 'Монитор очередей, :app: проблемы устранены',
            'greeting' => 'Проблемы с очередями',
            'greeting_resolved' => 'Проблемы с очередями устранены',
            'action' => 'Открыть монитор очередей',
        ],
    ],

    'wait' => [
        'seconds' => ':seconds с',
        'minutes' => ':minutes мин',
        'hours' => ':hours ч :minutes мин',
    ],

    'delayed' => [
        'minutes' => ':minutes мин|:minutes мин|:minutes мин',
        'hours' => ':hours ч',
    ],

    'activity' => [
        'heading' => 'Активность очередей',
        'description' => 'Текущие задания в каждой очереди — те же значения, что и в статистике выше',
        'running_since' => 'В обработке с',
        'queued' => 'В очереди',
        'reserved_tooltip' => 'Зарезервировано воркером',
        'queued_tooltip' => 'В очереди, готово к запуску',
        'empty_heading' => 'Нет активных заданий',
        'empty_description' => 'Сейчас нет заданий в ожидании или в обработке.',
    ],

    'breakdown' => [
        'heading' => 'Разбивка по заданиям',
        'description' => 'Выполненные и неудачные задания, сгруппированные по очередям',
        'processed' => 'Выполнено',
        'failed' => 'Неудачно',
        'avg_time' => 'Среднее время',
        'max_time' => 'Макс. время',
        'seconds' => ':seconds с',
        'total_processed' => 'Всего выполнено',
        'total_failed' => 'Всего неудачных',
        'empty_heading' => 'Нет активности',
        'empty_description' => 'За выбранный период ничего не выполнялось и не завершалось с ошибкой.',
    ],

    'periods' => [
        'label' => 'Период',
        'hour' => 'Последний час',
        'today' => 'Сегодня',
        '24h' => 'Последние 24 часа',
        '7d' => 'Последние 7 дней',
    ],

    'polling' => [
        'label' => 'Обновление',
        'default' => 'По умолчанию (:seconds с)',
        'default_off' => 'По умолчанию (выкл.)',
        '5s' => '5 секунд',
        '10s' => '10 секунд',
        '30s' => '30 секунд',
        '60s' => '60 секунд',
        'off' => 'Выключено',
    ],

];

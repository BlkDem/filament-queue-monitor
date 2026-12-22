@php
    use BlkDem\FilamentQueueMonitor\Support\Trans;
@endphp
<x-page-shell
    :breadcrumbs="[
        \BlkDem\FilamentQueueMonitor\Filament\Pages\Dashboard::getUrl() => Trans::get('navigation.label'),
        \BlkDem\FilamentQueueMonitor\Filament\Pages\Queues\ListQueues::getUrl() => Trans::get('navigation.queues'),
    ]"
    :heading="Trans::get('queue_details.title', ['name' => $queueInfo->name ?? $queue])"
    :subheading="Trans::get('queue_details.subheading')"
>
    <x-slot name="content">
        <x-filament::section
            :collapsible="false"
            :heading="Trans::get('queue_details.section_statistics')"
        >
            {{--
                Filament 4 styles the fi-wi-stats-overview-stat-* classes in
                its compiled theme; filament 3 styles its stat cards with the
                utility classes listed next to them, copied here from its own
                stat view so the cards look the same on both. The grid is
                inline because the app's tailwind build does not scan this
                package.
            --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                @foreach ([
                    ['label' => 'stats.pending', 'value' => $queueInfo->pending ?? 0, 'description' => 'stats.description.awaiting_processing'],
                    ['label' => 'stats.processing', 'value' => $queueInfo->processing ?? 0, 'description' => 'stats.description.currently_working'],
                    ['label' => 'stats.delayed', 'value' => $queueInfo->delayed ?? 0, 'description' => 'stats.description.scheduled_later'],
                    ['label' => 'stats.failed', 'value' => $queueInfo->failed ?? 0, 'description' => 'stats.description.failed_count'],
                ] as $stat)
                    @if (! \BlkDem\FilamentQueueMonitor\Support\Version::isFilament4())
                    {{-- filament-3 --}}
                    <div class="fi-wi-stats-overview-stat relative rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        <div class="fi-wi-stats-overview-stat-label text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ Trans::get($stat['label']) }}
                        </div>

                        <div class="fi-wi-stats-overview-stat-value mt-2 text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">
                            {{ $stat['value'] }}
                        </div>

                        <div class="fi-wi-stats-overview-stat-description mt-2 text-sm text-gray-500 dark:text-gray-400">
                            {{ Trans::get($stat['description']) }}
                        </div>
                    </div>
                    {{-- /filament-3 --}}
                    @else
                    <div class="fi-wi-stats-overview-stat">
                        <div class="fi-wi-stats-overview-stat-label">
                            {{ Trans::get($stat['label']) }}
                        </div>

                        <div class="fi-wi-stats-overview-stat-value">
                            {{ $stat['value'] }}
                        </div>

                        <div class="fi-wi-stats-overview-stat-description">
                            {{ Trans::get($stat['description']) }}
                        </div>
                    </div>
                    @endif
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section
            :collapsible="false"
            :heading="Trans::get('queue_details.section_details')"
        >
            <dl style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin: 0;">
                <div>
                    <dt style="font-size: 12px; font-weight: 500; opacity: 0.7;">{{ Trans::get('queue_details.oldest_wait') }}</dt>
                    <dd style="margin: 3px 0 0; font-size: 13px; overflow-wrap: anywhere;">
                        {{ Trans::waitFor($queueInfo?->oldestPendingWaitSeconds()) }}
                    </dd>
                </div>
                <div>
                    <dt style="font-size: 12px; font-weight: 500; opacity: 0.7;">{{ Trans::get('queue_details.last_activity') }}</dt>
                    <dd style="margin: 3px 0 0; font-size: 13px; overflow-wrap: anywhere;">
                        {{ isset($queueInfo->lastActivityAt) ? $queueInfo->lastActivityAt->format('Y-m-d H:i:s') : Trans::get('queue_details.not_available') }}
                    </dd>
                </div>
            </dl>
        </x-filament::section>

        <x-filament::actions>
            <x-filament::link
                :href="\BlkDem\FilamentQueueMonitor\Filament\Pages\Jobs\ListJobs::getUrl(['queue' => $queue])"
                icon="heroicon-o-arrow-right-end-on-rectangle"
            >
                {{ Trans::get('queue_details.view_jobs') }}
            </x-filament::link>
        </x-filament::actions>
    </x-slot>
</x-page-shell>

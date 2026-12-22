{{--
    Single page shell for the package, mirroring filament's own page layout.

    Filament 4 styles its fi-* classes in the compiled theme, so the classes
    alone are enough there. Filament 3 does not: its page and header get their
    look from utility classes next to the fi-* ones, which is why on 3 the
    heading came out unstyled, with no padding, and why a wide table pushed the
    page under the sidebar. The grid with auto-cols-fr is what lets a wide
    table scroll inside the page instead of widening it. So on 3 the shell
    repeats filament 3's own page and header markup, utilities included; they
    are in the compiled theme because filament's own views use them.

    The version switch stays inside the one root element: Livewire wraps a
    top-level @if in comment markers, the comment became the component's root
    node, and after the first update (a sort, a filter) Livewire could no
    longer find the component, so nothing on the page reacted any more.
--}}
@php
    $heading ??= null;
    $subheading ??= null;
    $backUrl ??= null;
    $backLabel ??= null;
    $content ??= null;
@endphp
<div class="fi-page">
    @if (! \BlkDem\FilamentQueueMonitor\Support\Version::isFilament4())
    {{-- filament-3 --}}
    <section class="flex flex-col gap-y-8 py-8">
        <header class="fi-header flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                @if (filled($breadcrumbs ?? []))
                    <x-filament::breadcrumbs :breadcrumbs="$breadcrumbs" class="mb-2 hidden sm:block" />
                @endif

                @if (filled($heading))
                    <h1 class="fi-header-heading text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
                        {{ $heading }}
                    </h1>
                @endif

                @if (filled($subheading))
                    <p class="fi-header-subheading mt-2 max-w-2xl text-lg text-gray-600 dark:text-gray-400">
                        {{ $subheading }}
                    </p>
                @endif
            </div>

            @if (filled($backUrl))
                <div @class(['flex shrink-0 items-center gap-3', 'sm:mt-7' => filled($breadcrumbs ?? [])])>
                    <x-filament::link :href="$backUrl" icon="heroicon-o-arrow-left">
                        {{ $backLabel }}
                    </x-filament::link>
                </div>
            @endif
        </header>

        <div class="grid flex-1 auto-cols-fr gap-y-8">
            {{ $content }}
        </div>
    </section>
    {{-- /filament-3 --}}
    @else
    <div class="fi-page-header-main-ctn">
        <header
            @class([
                'fi-header',
                'fi-header-has-subheading' => filled($subheading),
            ])
        >
            <div>
                @if (filled($breadcrumbs ?? []))
                    <x-filament::breadcrumbs :breadcrumbs="$breadcrumbs" />
                @endif

                @if (filled($heading))
                    <h1 class="fi-header-heading">
                        {{ $heading }}
                    </h1>
                @endif

                @if (filled($subheading))
                    <p class="fi-header-subheading">
                        {{ $subheading }}
                    </p>
                @endif
            </div>

            @if (filled($backUrl))
                <div class="fi-header-actions-ctn">
                    <x-filament::link :href="$backUrl" icon="heroicon-o-arrow-left">
                        {{ $backLabel }}
                    </x-filament::link>
                </div>
            @endif
        </header>
    </div>

    <div class="fi-page-main">
        <div class="fi-page-content">
            {{ $content }}
        </div>
    </div>
    @endif
</div>

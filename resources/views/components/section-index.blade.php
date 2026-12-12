@props([
    'title',
    'description',
    'heading',
    'lede',
    'note' => null,
    'categories' => [],
    'adPlacement',
    'feedAds' => [],
])

{{--
    Tools index of one calculator section: a dark header with an in-page filter, a category jump
    list, then every category with its calculators. `feedAds` maps a category slug to the placement
    of an in-feed ad shown as the last card of that category's grid.
--}}
@php
    $categories = collect($categories)->filter(fn ($category) => is_array($category) && ! empty($category['tools']))->values();
    $toolCount = $categories->sum(fn ($category) => count($category['tools']));
@endphp

<x-app-layout :title="$title" :description="$description">
    <section class="relative isolate bg-slate-950 text-white">
        <div class="home-hero-grid pointer-events-none absolute inset-0 -z-10" aria-hidden="true"></div>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
            <nav aria-label="Breadcrumb" class="text-[13px] text-slate-400">
                <a href="{{ route('home') }}" class="hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500">Home</a>
                <span class="mx-1.5" aria-hidden="true">/</span>
                <span class="text-slate-200" aria-current="page">{{ $heading }}</span>
            </nav>

            <h1 class="home-rise mt-4 text-3xl font-bold tracking-tight sm:text-4xl">{{ $heading }}</h1>
            <p class="home-rise home-rise-1 mt-3 max-w-3xl text-base leading-7 text-slate-300">{{ $lede }}</p>
            @if(filled($note))
                <p class="home-rise home-rise-1 mt-2 max-w-3xl text-sm text-slate-400">{{ $note }}</p>
            @endif

            <div class="home-rise home-rise-2 mt-6 flex max-w-xl flex-col gap-2">
                <label for="tool-filter" class="sr-only">Filter {{ $heading }}</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18l-7 8.5V19l-4 2v-8.5L3 4z"></path>
                    </svg>
                    <input id="tool-filter" type="search" data-tool-filter autocomplete="off" spellcheck="false" placeholder="Filter these {{ number_format($toolCount) }} calculators" class="h-12 w-full rounded-xl border border-transparent bg-white pl-11 pr-4 text-base text-slate-900 placeholder:text-slate-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/40">
                </div>
                <p class="text-[13px] text-slate-400" data-filter-count aria-live="polite">{{ number_format($toolCount) }} {{ $toolCount === 1 ? 'calculator' : 'calculators' }}</p>
            </div>
        </div>
    </section>

    @if($categories->count() > 1)
        <nav aria-label="Categories" class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl gap-2 overflow-x-auto px-4 py-3 sm:px-6 lg:flex-wrap lg:px-8">
                @foreach($categories as $category)
                    <a href="#{{ $category['slug'] }}" class="shrink-0 rounded-lg border border-slate-200 px-3 py-1.5 text-[13px] font-medium text-slate-700 transition-colors duration-150 hover:border-primary-500 hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                        {{ $category['title'] }}
                        <span class="ml-1 font-mono text-[11px] tabular-nums text-slate-400">{{ count($category['tools']) }}</span>
                    </a>
                @endforeach
            </div>
        </nav>
    @endif

    <section class="bg-slate-50 py-10 lg:py-14">
        <div class="mx-auto max-w-7xl space-y-12 px-4 sm:px-6 lg:px-8">
            @foreach($categories as $category)
                <div id="{{ $category['slug'] }}" class="scroll-mt-24" data-filter-group>
                    <div class="mb-5 flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between sm:gap-6">
                        <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ $category['title'] }}</h2>
                        @if(filled($category['description'] ?? null))
                            <p class="text-sm text-slate-600 sm:text-right">{{ $category['description'] }}</p>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach($category['tools'] as $tool)
                            <a href="{{ route($tool['route_name']) }}" data-filter-item data-filter-text="{{ Str::lower($tool['title'].' '.($tool['description'] ?? '')) }}" class="home-card group flex flex-col rounded-xl border border-slate-200 bg-white px-4 py-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                                <h3 class="text-sm font-semibold text-slate-900 group-hover:text-primary-700">{{ $tool['title'] }}</h3>
                                @if(filled($tool['description'] ?? null))
                                    <p class="mt-0.5 text-[13px] leading-5 text-slate-600">{{ $tool['description'] }}</p>
                                @endif
                            </a>
                        @endforeach

                        @foreach($category['elsewhere'] ?? [] as $link)
                            @continue(! Route::has($link['route']))
                            <a href="{{ route($link['route']) }}" data-filter-item data-filter-linked data-filter-text="{{ Str::lower($link['title'].' '.($link['description'] ?? '')) }}" class="home-card group flex flex-col rounded-xl border border-dashed border-slate-300 bg-white px-4 py-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                                <h3 class="text-sm font-semibold text-slate-900 group-hover:text-primary-700">{{ $link['title'] }}</h3>
                                @if(filled($link['description'] ?? null))
                                    <p class="mt-0.5 text-[13px] leading-5 text-slate-600">{{ $link['description'] }}</p>
                                @endif
                            </a>
                        @endforeach

                        @isset($feedAds[$category['slug']])
                            <x-ads type="feed" :placement="$feedAds[$category['slug']]" />
                        @endisset
                    </div>
                </div>
            @endforeach

            <div data-filter-empty hidden class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                <p class="text-base font-semibold text-slate-900">No calculator here matches that.</p>
                <p class="mt-1 text-sm text-slate-600">Try fewer words, or use the search at the top of the page to look across every subject.</p>
                <div class="mt-4 flex flex-wrap justify-center gap-3">
                    <button type="button" data-filter-clear class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:border-slate-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Clear filter</button>
                    <a href="{{ \App\Support\DdHelp::feedback('feature') }}" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Request a calculator</a>
                </div>
            </div>
        </div>
    </section>

    <x-ads type="multiplex" :placement="$adPlacement" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" />
</x-app-layout>

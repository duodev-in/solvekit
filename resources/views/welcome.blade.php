@php
    $total = number_format($totalCalculators);
    $firstQuantity = $converter->first();

    $schemas = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'SolveKit',
            'url' => url('/'),
            'description' => "{$total} free online calculators and converters in {$sections->count()} subjects.",
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'SolveKit calculator sections',
            'itemListElement' => $sections->map(fn ($section, $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $section['title'],
                'url' => $section['url'],
            ])->all(),
        ],
    ];
@endphp

<x-app-layout
    title="SolveKit - {{ $total }} Free Online Calculators and Converters"
    description="{{ $total }} free calculators for finance, math, physics, health, construction, cooking, unit conversion and more. Search, enter your numbers and see how each answer is worked out. No sign-up."
>
    @push('head')
        @foreach($schemas as $schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @endforeach
    @endpush

    {{-- Hero: search on the left, a working converter on the right --}}
    <section class="home-hero relative isolate bg-slate-950 text-white">
        <div class="home-hero-grid pointer-events-none absolute inset-0 -z-10" aria-hidden="true"></div>

        {{-- Plotted curve and drifting shapes. Decorative only. --}}
        <svg class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-32 w-full text-primary-500 sm:h-44" viewBox="0 0 1200 300" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <path class="home-curve" pathLength="1" d="M0 230 C 150 230, 210 70, 360 70 S 570 230, 720 230 S 930 40, 1080 40 S 1180 120, 1200 140" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity="0.35" vector-effect="non-scaling-stroke" />
            <path d="M0 230 C 150 230, 210 70, 360 70 S 570 230, 720 230 S 930 40, 1080 40 S 1180 120, 1200 140 L1200 300 L0 300 Z" fill="currentColor" opacity="0.05" />
        </svg>
        <svg class="home-float pointer-events-none absolute left-[6%] top-10 -z-10 hidden h-16 w-16 text-slate-700 lg:block" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <circle cx="32" cy="32" r="26" /><path d="M32 32L52 20M32 32v26" stroke-linecap="round" />
        </svg>
        <svg class="home-float home-float-slow pointer-events-none absolute right-[4%] top-16 -z-10 hidden h-14 w-14 text-slate-700 xl:block" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="M8 54L32 10l24 44H8z" stroke-linejoin="round" /><path d="M32 10v44" stroke-dasharray="3 4" />
        </svg>

        <div class="mx-auto grid max-w-7xl gap-10 px-4 pb-16 pt-12 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8 lg:pb-28 lg:pt-20">
            <div class="min-w-0 lg:col-span-7">
                <p class="home-rise inline-flex items-center gap-2 rounded-full border border-slate-700 bg-slate-900/70 px-3 py-1 text-xs font-medium text-slate-300">
                    <span class="relative flex h-2 w-2" aria-hidden="true">
                        <span class="home-ping absolute inline-flex h-full w-full rounded-full bg-primary-500"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-primary-500"></span>
                    </span>
                    Free to use. No account needed.
                </p>

                <h1 class="home-rise home-rise-1 mt-5 text-4xl font-bold leading-[1.1] tracking-tight sm:text-5xl lg:text-6xl">
                    The right calculator,<br class="hidden sm:block">
                    <span class="text-primary-500">found in seconds.</span>
                </h1>

                <p class="home-rise home-rise-2 mt-5 max-w-xl text-base leading-7 text-slate-300 sm:text-lg">
                    SolveKit has {{ $total }} free calculators across {{ $sections->count() }} subjects, from mortgages and BMI to matrices and concrete. Type what you need, enter your numbers, and see how the answer is worked out.
                </p>

                <div class="home-rise home-rise-3 mt-8 max-w-xl">
                    <x-tool-search id="hero-search" size="large" placeholder="Search {{ $total }} calculators" />

                    @if($searchExamples !== [])
                        <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                            <span class="text-slate-400">Try</span>
                            @foreach($searchExamples as $example)
                                <button type="button" data-search-example="{{ $example }}" data-search-target="hero-search" class="rounded-full border border-slate-700 px-3 py-1 text-slate-200 transition-colors duration-200 hover:border-primary-500 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500">{{ $example }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <a href="#sections" class="home-rise home-rise-3 mt-8 inline-flex items-center gap-2 text-sm font-semibold text-slate-200 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-500">
                    Or browse by subject
                    <svg class="home-nudge h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </a>
            </div>

            @if($firstQuantity)
                <div class="home-rise home-rise-2 min-w-0 lg:col-span-5">
                    <section
                        aria-labelledby="quick-convert-title"
                        data-home-converter
                        data-quantities="{{ $converter->toJson(JSON_UNESCAPED_UNICODE) }}"
                        class="rounded-xl border border-slate-200 bg-white p-5 text-slate-900 shadow-2xl shadow-slate-950/40 sm:p-6"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <h2 id="quick-convert-title" class="text-sm font-semibold text-slate-900">Quick convert</h2>
                            <span class="text-xs text-slate-500">Works as you type</span>
                        </div>

                        <div class="-mx-1 mt-4 flex gap-1 overflow-x-auto px-1 pb-1" role="group" aria-label="Quantity">
                            @foreach($converter as $quantity)
                                <button type="button" data-conv-quantity="{{ $quantity['key'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="shrink-0 rounded-lg border border-slate-200 px-3 py-1.5 text-[13px] font-medium text-slate-600 transition-colors duration-150 hover:border-slate-300 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 aria-pressed:border-primary-600 aria-pressed:bg-primary-600 aria-pressed:text-white">{{ $quantity['label'] }}</button>
                            @endforeach
                        </div>

                        <div class="mt-4 grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-end gap-2">
                            <div class="col-span-3">
                                <label for="conv-value" class="block text-[13px] font-medium text-slate-700">Value</label>
                                <input id="conv-value" data-conv-value type="text" inputmode="decimal" autocomplete="off" value="{{ $firstQuantity['value'] }}" class="mt-1 h-11 w-full rounded-lg border border-slate-300 px-3 font-mono text-base text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                            </div>
                            <div class="min-w-0">
                                <label for="conv-from" class="block text-[13px] font-medium text-slate-700">From</label>
                                <select id="conv-from" data-conv-from class="mt-1 h-11 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                                    @foreach($firstQuantity['units'] as $key => $unit)
                                        <option value="{{ $key }}" @selected($key === $firstQuantity['from'])>{{ $unit['name'] }} ({{ $unit['symbol'] }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="button" data-conv-swap class="mb-0.5 inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-transform duration-200 hover:rotate-180 hover:border-primary-500 hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                                <span class="sr-only">Swap units</span>
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                            </button>
                            <div class="min-w-0">
                                <label for="conv-to" class="block text-[13px] font-medium text-slate-700">To</label>
                                <select id="conv-to" data-conv-to class="mt-1 h-11 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                                    @foreach($firstQuantity['units'] as $key => $unit)
                                        <option value="{{ $key }}" @selected($key === $firstQuantity['to'])>{{ $unit['name'] }} ({{ $unit['symbol'] }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div data-conv-output class="mt-4 rounded-lg bg-slate-900 px-4 py-4 text-white" aria-live="polite">
                            <p class="text-xs font-medium text-slate-400">Result</p>
                            <p class="mt-1 flex flex-wrap items-baseline gap-x-2 break-all font-mono text-3xl font-semibold tabular-nums">
                                <span data-conv-result>&mdash;</span>
                                <span data-conv-unit class="text-base font-medium text-slate-300"></span>
                            </p>
                            <p data-conv-equation class="mt-1 text-xs text-slate-400">Enter a number to convert.</p>
                        </div>

                        <a data-conv-link href="{{ $firstQuantity['url'] ?? '#' }}" @if(! $firstQuantity['url']) hidden @endif class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                            <span data-conv-link-label>Open the full {{ strtolower($firstQuantity['label']) }} converter</span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                        </a>
                    </section>
                </div>
            @endif
        </div>
    </section>

    {{-- Facts, all counted from the calculator configs --}}
    <section aria-label="SolveKit in numbers" class="border-b border-slate-200 bg-white">
        <dl class="mx-auto grid max-w-7xl grid-cols-2 gap-px bg-slate-200 lg:grid-cols-4">
            <div class="flex flex-col-reverse bg-white px-4 py-6 sm:px-6 lg:px-8">
                <dt class="mt-1 text-sm text-slate-600">Calculators</dt>
                <dd class="font-mono text-3xl font-semibold tabular-nums text-slate-900" data-count-to="{{ $totalCalculators }}">{{ $total }}</dd>
            </div>
            <div class="flex flex-col-reverse bg-white px-4 py-6 sm:px-6 lg:px-8">
                <dt class="mt-1 text-sm text-slate-600">Subjects</dt>
                <dd class="font-mono text-3xl font-semibold tabular-nums text-slate-900" data-count-to="{{ $sections->count() }}">{{ $sections->count() }}</dd>
            </div>
            <div class="flex flex-col-reverse bg-white px-4 py-6 sm:px-6 lg:px-8">
                <dt class="mt-1 text-sm text-slate-600">Categories</dt>
                <dd class="font-mono text-3xl font-semibold tabular-nums text-slate-900" data-count-to="{{ $totalCategories }}">{{ number_format($totalCategories) }}</dd>
            </div>
            <div class="flex flex-col-reverse bg-white px-4 py-6 sm:px-6 lg:px-8">
                <dt class="mt-1 text-sm text-slate-600">No account, no paywall</dt>
                <dd class="text-3xl font-semibold text-slate-900">Free</dd>
            </div>
        </dl>
    </section>

    {{-- Sections --}}
    <section id="sections" class="scroll-mt-20 bg-slate-50 py-16 lg:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl" data-reveal>
                <h2 class="text-3xl font-bold tracking-tight text-slate-900">Browse by subject</h2>
                <p class="mt-3 text-base leading-7 text-slate-600">{{ $sections->count() }} subjects, each split into categories. Open a subject to see every calculator in it.</p>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach($sections as $section)
                    <article class="home-card group relative flex flex-col rounded-xl border border-slate-200 bg-white p-5" data-reveal style="--reveal-delay: {{ ($loop->index % 4) * 60 }}ms">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 transition-colors duration-200 group-hover:bg-slate-900">
                                <svg class="h-5 w-5 {{ $section['tint'] }} transition-colors duration-200 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $section['icon'] }}"></path>
                                </svg>
                            </span>
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold tabular-nums text-slate-700">{{ number_format($section['count']) }}</span>
                        </div>

                        <h3 class="mt-4 text-base font-semibold text-slate-900">
                            <a href="{{ $section['url'] }}" class="hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">{{ $section['title'] }}</a>
                        </h3>
                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $section['description'] }}</p>

                        <ul class="mt-4 space-y-1.5 border-t border-slate-100 pt-4 text-[13px]">
                            @foreach(array_slice($section['categories'], 0, 3) as $category)
                                <li>
                                    <a href="{{ $category['url'] }}" class="flex items-center justify-between gap-3 text-slate-600 hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                                        <span class="truncate">{{ $category['title'] }}</span>
                                        <span class="shrink-0 font-mono text-[11px] tabular-nums text-slate-400">{{ $category['count'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        <a href="{{ $section['url'] }}" class="mt-auto inline-flex items-center gap-1 pt-4 text-sm font-semibold text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                            See all {{ number_format($section['count']) }}<span class="sr-only"> {{ $section['title'] }} calculators</span>
                            <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                        </a>
                    </article>
                @endforeach

                <x-ads type="feed" placement="home-category-grid" class="self-center" />
            </div>
        </div>
    </section>

    {{-- Start here: editorial picks, not a popularity ranking (config/home.php) --}}
    @if($featured->isNotEmpty())
        <section id="start-here" class="scroll-mt-20 bg-white py-16 lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl" data-reveal>
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">Start here</h2>
                    <p class="mt-3 text-base leading-7 text-slate-600">A few everyday calculators from each area. For anything else, use the search at the top of any page.</p>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($featured as $group)
                        <section aria-labelledby="start-{{ $loop->index }}" class="rounded-xl border border-slate-200 bg-white" data-reveal style="--reveal-delay: {{ ($loop->index % 3) * 60 }}ms">
                            <h3 id="start-{{ $loop->index }}" class="border-b border-slate-200 px-5 py-3 text-sm font-semibold text-slate-900">{{ $group['title'] }}</h3>
                            <ul class="divide-y divide-slate-100">
                                @foreach($group['tools'] as $tool)
                                    <li>
                                        <a href="{{ $tool['url'] }}" class="home-row group flex items-center justify-between gap-3 px-5 py-3 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600">
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-medium text-slate-900 group-hover:text-primary-700">{{ $tool['title'] }}</span>
                                                <span class="block truncate text-[13px] text-slate-500">{{ $tool['description'] !== '' ? $tool['description'] : $tool['section'] }}</span>
                                            </span>
                                            <svg class="h-4 w-4 shrink-0 text-slate-300 transition-all duration-200 group-hover:translate-x-1 group-hover:text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- How it works --}}
    <section class="border-y border-slate-200 bg-slate-50 py-16 lg:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl" data-reveal>
                <h2 class="text-3xl font-bold tracking-tight text-slate-900">How it works</h2>
                <p class="mt-3 text-base leading-7 text-slate-600">Every calculator uses the same layout, so once you have used one you know them all.</p>
            </div>

            <ol class="mt-10 grid grid-cols-1 gap-4 md:grid-cols-3">
                <li class="rounded-xl border border-slate-200 bg-white p-5" data-reveal>
                    <svg class="home-illustration h-36 w-full" viewBox="0 0 320 144" fill="none" role="img" aria-label="A search box with a list of matching calculators">
                        <rect x="24" y="16" width="272" height="36" rx="8" class="fill-white stroke-slate-300" stroke-width="1.5" />
                        <circle cx="44" cy="33" r="6" class="stroke-slate-400" stroke-width="1.5" /><path d="M48.5 37.5l4.5 4.5" class="stroke-slate-400" stroke-width="1.5" stroke-linecap="round" />
                        <rect x="62" y="28" width="76" height="10" rx="3" class="fill-slate-800" />
                        <rect class="home-caret fill-primary-600" x="142" y="24" width="2" height="18" />
                        <rect x="24" y="62" width="272" height="66" rx="8" class="fill-white stroke-slate-200" stroke-width="1.5" />
                        <rect x="32" y="68" width="256" height="18" rx="5" class="fill-primary-50" />
                        <rect x="40" y="74" width="96" height="6" rx="3" class="fill-primary-600" /><rect x="248" y="73" width="32" height="8" rx="3" class="fill-primary-100" />
                        <rect x="40" y="95" width="120" height="6" rx="3" class="fill-slate-300" /><rect x="248" y="94" width="32" height="8" rx="3" class="fill-slate-100" />
                        <rect x="40" y="113" width="84" height="6" rx="3" class="fill-slate-300" /><rect x="248" y="112" width="32" height="8" rx="3" class="fill-slate-100" />
                    </svg>
                    <p class="mt-4 font-mono text-xs font-semibold text-primary-700">Step 1</p>
                    <h3 class="mt-1 text-base font-semibold text-slate-900">Find the calculator</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Search by name or topic, or browse a subject. Press <kbd class="rounded border border-slate-200 bg-slate-50 px-1 font-sans text-xs">/</kbd> on any page to jump to the search box.</p>
                </li>

                <li class="rounded-xl border border-slate-200 bg-white p-5" data-reveal style="--reveal-delay: 80ms">
                    <svg class="home-illustration h-36 w-full" viewBox="0 0 320 144" fill="none" role="img" aria-label="A form with number fields and a unit menu">
                        <rect x="24" y="12" width="272" height="120" rx="8" class="fill-white stroke-slate-200" stroke-width="1.5" />
                        <rect x="40" y="26" width="56" height="6" rx="3" class="fill-slate-400" />
                        <rect x="40" y="38" width="150" height="28" rx="6" class="fill-white stroke-slate-300" stroke-width="1.5" /><rect x="50" y="48" width="44" height="8" rx="3" class="fill-slate-800" />
                        <rect x="198" y="38" width="82" height="28" rx="6" class="fill-slate-50 stroke-slate-300" stroke-width="1.5" /><rect x="208" y="48" width="34" height="8" rx="3" class="fill-slate-500" /><path d="M262 49l5 5 5-5" class="stroke-slate-500" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <rect x="40" y="78" width="72" height="6" rx="3" class="fill-slate-400" />
                        <rect class="home-field stroke-primary-600" x="40" y="90" width="240" height="28" rx="6" fill="white" stroke-width="2" /><rect x="50" y="100" width="58" height="8" rx="3" class="fill-slate-800" />
                        <rect class="home-caret fill-primary-600" x="112" y="96" width="2" height="16" />
                    </svg>
                    <p class="mt-4 font-mono text-xs font-semibold text-primary-700">Step 2</p>
                    <h3 class="mt-1 text-base font-semibold text-slate-900">Enter your numbers</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Type values in the units you work in. The answer updates as you type, and example values show what a filled-in form looks like.</p>
                </li>

                <li class="rounded-xl border border-slate-200 bg-white p-5" data-reveal style="--reveal-delay: 160ms">
                    <svg class="home-illustration h-36 w-full" viewBox="0 0 320 144" fill="none" role="img" aria-label="A result with a chart and the steps used to reach it">
                        <rect x="24" y="12" width="124" height="120" rx="8" class="fill-slate-900" />
                        <rect x="38" y="28" width="40" height="6" rx="3" class="fill-slate-500" />
                        <rect x="38" y="44" width="88" height="16" rx="4" class="fill-white" />
                        <path class="home-draw stroke-primary-500" pathLength="1" d="M38 112c14 0 16-26 30-26s14 14 26 14 16-22 40-28" stroke-width="2.5" stroke-linecap="round" />
                        <rect x="160" y="12" width="136" height="120" rx="8" class="fill-white stroke-slate-200" stroke-width="1.5" />
                        <rect x="174" y="28" width="60" height="6" rx="3" class="fill-slate-800" />
                        <rect x="174" y="48" width="108" height="6" rx="3" class="fill-slate-300" />
                        <rect x="174" y="64" width="92" height="6" rx="3" class="fill-slate-300" />
                        <rect x="174" y="80" width="100" height="6" rx="3" class="fill-slate-300" />
                        <rect x="174" y="100" width="108" height="18" rx="5" class="fill-primary-50" /><rect x="182" y="106" width="64" height="6" rx="3" class="fill-primary-600" />
                    </svg>
                    <p class="mt-4 font-mono text-xs font-semibold text-primary-700">Step 3</p>
                    <h3 class="mt-1 text-base font-semibold text-slate-900">Read the answer and the method</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Each calculator has a How it works tab under the result. Many also show the formula, the working for your numbers and answers to common questions.</p>
                </li>
            </ol>
        </div>
    </section>

    {{-- What you get --}}
    <section class="bg-white py-16 lg:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl" data-reveal>
                <h2 class="text-3xl font-bold tracking-tight text-slate-900">Built to be checked, not just trusted</h2>
                <p class="mt-3 text-base leading-7 text-slate-600">A number is only useful if you can see where it came from.</p>
            </div>

            @php
                $features = [
                    ['title' => 'The method is on the page', 'text' => 'Every calculator explains how it works, so you can follow the calculation instead of taking the result on faith.', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                    ['title' => 'Reference data with a source', 'text' => 'Tax tables, growth charts, material properties and similar data are taken from named, published sources and cited where they are used.', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                    ['title' => 'Exact answers in maths', 'text' => 'Math calculators keep fractions, roots and π exact wherever the maths allows, with the decimal shown beside them.', 'icon' => 'M7 20l4-16m2 16l4-16M6 9h14M4 15h14'],
                    ['title' => 'Your currency', 'text' => "Money calculators that are not tied to one country's rules let you choose from {$currencyCount} currencies, including lakh and crore grouping for rupees.", 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
                    ['title' => 'Calculated on your device', 'text' => 'Calculations run in your browser. The numbers you type into a calculator are not sent to our servers.', 'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
                    ['title' => 'Works on any screen', 'text' => 'On a phone the inputs, the answer and the explanation stack in that order, so the result is always directly under what you typed.', 'icon' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z'],
                ];
            @endphp

            <ul class="mt-10 grid grid-cols-1 gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($features as $feature)
                    <li class="flex gap-4" data-reveal style="--reveal-delay: {{ ($loop->index % 3) * 60 }}ms">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $feature['icon'] }}"></path></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">{{ $feature['title'] }}</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-600">{{ $feature['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>

            <p class="mt-10 max-w-3xl border-l-2 border-slate-300 pl-4 text-sm leading-6 text-slate-600" data-reveal>
                Health calculators are for information and education, not a diagnosis or medical advice. Finance calculators give estimates for planning, not financial, tax or legal advice.
            </p>
        </div>
    </section>

    {{-- Latest posts from the blog (DD Management); hidden while there are none --}}
    @if($latestPosts !== [])
        <section aria-labelledby="latest-posts" class="border-t border-slate-200 bg-slate-50 py-16 lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
                    <div class="max-w-2xl">
                        <h2 id="latest-posts" class="text-3xl font-bold tracking-tight text-slate-900">From the blog</h2>
                        <p class="mt-3 text-base leading-7 text-slate-600">How calculations work, with worked examples.</p>
                    </div>
                    <a href="{{ route('blog.index') }}" class="text-sm font-semibold text-primary-700 hover:underline">All posts</a>
                </div>
                <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($latestPosts as $post)
                        <x-blog.card :post="$post" data-reveal style="--reveal-delay: {{ $loop->index * 60 }}ms" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Feedback --}}
    <section class="bg-slate-950 py-16 text-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8" data-reveal>
            <div class="max-w-xl">
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Missing a calculator, or found a wrong answer?</h2>
                <p class="mt-3 text-base leading-7 text-slate-300">Tell us. Every request and bug report is reviewed by the SolveKit team.</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <a href="{{ \App\Support\DdHelp::feedback('feature') }}" class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Request a calculator</a>
                <a href="{{ \App\Support\DdHelp::feedback('bug') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-600 px-5 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:border-slate-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Report a bug</a>
                <a href="{{ route('contact.create') }}" class="inline-flex items-center justify-center rounded-lg px-5 py-3 text-sm font-semibold text-slate-200 transition-colors duration-200 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Contact us</a>
            </div>
        </div>
    </section>

    <x-ads type="multiplex" placement="home-bottom" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" />
</x-app-layout>

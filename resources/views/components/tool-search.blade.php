@props([
    'id',
    'size' => 'compact',
    'placeholder' => 'Search calculators',
    'label' => 'Search all calculators',
])

{{--
    Instant search over every calculator (resources/js/site/search.js). The tool list is fetched
    from the search index the first time a search box is focused, never on page load.
--}}
@php
    $isLarge = $size === 'large';
@endphp

<div
    id="{{ $id }}"
    data-tool-search
    data-index-url="{{ route('search.index', [], false) }}"
    data-request-url="{{ \App\Support\DdHelp::feedback('feature') }}"
    {{ $attributes->class(['relative']) }}
>
    <label for="{{ $id }}-input" class="sr-only">{{ $label }}</label>
    <div class="relative">
        <svg class="pointer-events-none absolute top-1/2 -translate-y-1/2 text-slate-400 {{ $isLarge ? 'left-4 h-5 w-5' : 'left-2.5 h-4 w-4' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"></path>
        </svg>
        <input
            id="{{ $id }}-input"
            type="search"
            data-search-input
            role="combobox"
            aria-expanded="false"
            aria-controls="{{ $id }}-results"
            aria-autocomplete="list"
            autocomplete="off"
            autocapitalize="off"
            spellcheck="false"
            enterkeyhint="search"
            placeholder="{{ $placeholder }}"
            class="w-full border bg-white text-slate-900 placeholder:text-slate-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/40 [&::-webkit-search-cancel-button]:hidden {{ $isLarge ? 'h-14 rounded-xl border-transparent pl-12 pr-14 text-base shadow-lg shadow-slate-950/20' : 'h-9 rounded-lg border-slate-200 pl-8 pr-8 text-[13px]' }}"
        >
        <kbd class="pointer-events-none absolute top-1/2 hidden -translate-y-1/2 rounded border border-slate-200 bg-slate-50 font-sans font-medium text-slate-500 sm:block {{ $isLarge ? 'right-4 px-2 py-0.5 text-xs' : 'right-2 px-1.5 text-[10px]' }}" aria-hidden="true">/</kbd>
    </div>

    <div data-search-panel hidden class="absolute top-full z-50 mt-2 overflow-hidden rounded-xl border border-slate-200 bg-white text-left shadow-xl shadow-slate-900/15 {{ $isLarge ? 'inset-x-0' : 'right-0 w-[26rem] max-w-[calc(100vw-2rem)]' }}">
        <ul id="{{ $id }}-results" data-search-results role="listbox" aria-label="Matching calculators" class="max-h-[60vh] overflow-y-auto p-1.5"></ul>
        <p data-search-status hidden role="status" class="px-4 py-3 text-sm text-slate-600"></p>
    </div>
</div>

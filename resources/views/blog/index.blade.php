@php
    $activeCategory = collect($categories)->firstWhere('slug', $filters['category']);
    $heading = $activeCategory['name'] ?? ($filters['tag'] ? 'Posts tagged '.$filters['tag'] : 'Blog');
    $currentPage = (int) ($meta['current_page'] ?? 1);
    $lastPage = (int) ($meta['last_page'] ?? 1);
    $query = array_filter($filters);
    $isFiltered = $query !== [];
@endphp

<x-app-layout
    :title="($isFiltered || $currentPage > 1 ? $heading.' | ' : '').'SolveKit Blog'.($currentPage > 1 ? ' - Page '.$currentPage : '')"
    description="Articles from SolveKit: how calculations work, worked examples and guides to choosing the right calculator."
    :robots="filled($filters['q']) ? 'noindex, follow' : 'index, follow'"
>
    @push('head')
        <link rel="alternate" type="application/rss+xml" title="SolveKit Blog" href="{{ route('blog.feed') }}">
    @endpush

    <section class="relative isolate bg-slate-950 text-white">
        <div class="home-hero-grid pointer-events-none absolute inset-0 -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
            <nav aria-label="Breadcrumb" class="text-[13px] text-slate-400">
                <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                <span class="mx-1.5" aria-hidden="true">/</span>
                @if($isFiltered)
                    <a href="{{ route('blog.index') }}" class="hover:text-white">Blog</a>
                    <span class="mx-1.5" aria-hidden="true">/</span>
                    <span class="text-slate-200" aria-current="page">{{ $heading }}</span>
                @else
                    <span class="text-slate-200" aria-current="page">Blog</span>
                @endif
            </nav>
            <h1 class="home-rise mt-4 text-3xl font-bold tracking-tight sm:text-4xl">{{ $heading }}</h1>
            <p class="home-rise home-rise-1 mt-3 max-w-2xl text-base leading-7 text-slate-300">How calculations work, worked examples, and guides to picking the right calculator.</p>

            <form method="GET" action="{{ route('blog.index') }}" role="search" class="home-rise home-rise-2 mt-6 flex max-w-xl gap-2">
                <label for="blog-search" class="sr-only">Search the blog</label>
                <input id="blog-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search articles" class="h-12 min-w-0 flex-1 rounded-xl border border-transparent bg-white px-4 text-base text-slate-900 placeholder:text-slate-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/40">
                <button type="submit" class="h-12 rounded-xl bg-primary-600 px-5 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Search</button>
            </form>
        </div>
    </section>

    @if($categories !== [])
        <nav aria-label="Categories" class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl gap-2 overflow-x-auto px-4 py-3 sm:px-6 lg:flex-wrap lg:px-8">
                <a href="{{ route('blog.index') }}" @if(! $filters['category']) aria-current="page" @endif class="shrink-0 rounded-lg border px-3 py-1.5 text-[13px] font-medium {{ ! $filters['category'] ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 text-slate-700 hover:border-primary-500 hover:text-primary-700' }}">All posts</a>
                @foreach($categories as $category)
                    @php $isActive = $filters['category'] === $category['slug']; @endphp
                    <a href="{{ route('blog.index', ['category' => $category['slug']]) }}" @if($isActive) aria-current="page" @endif class="shrink-0 rounded-lg border px-3 py-1.5 text-[13px] font-medium {{ $isActive ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 text-slate-700 hover:border-primary-500 hover:text-primary-700' }}">
                        {{ $category['name'] }}
                        <span class="ml-1 font-mono text-[11px] tabular-nums {{ $isActive ? 'text-slate-300' : 'text-slate-400' }}">{{ $category['post_count'] }}</span>
                    </a>
                @endforeach
            </div>
        </nav>
    @endif

    <section class="bg-slate-50 py-10 lg:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if($unavailable)
                <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center">
                    <p class="text-base font-semibold text-slate-900">The blog could not be loaded right now.</p>
                    <p class="mt-1 text-sm text-slate-600">Please try again in a few minutes. The calculators work as usual.</p>
                </div>
            @elseif($posts === [])
                <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                    <p class="text-base font-semibold text-slate-900">{{ $isFiltered ? 'No posts match that.' : 'No posts yet.' }}</p>
                    @if($isFiltered)
                        <a href="{{ route('blog.index') }}" class="mt-3 inline-block text-sm font-semibold text-primary-700 hover:underline">See all posts</a>
                    @endif
                </div>
            @else
                @if(filled($filters['q']))
                    <p class="mb-6 text-sm text-slate-600" aria-live="polite">{{ number_format((int) ($meta['total'] ?? count($posts))) }} {{ (int) ($meta['total'] ?? 0) === 1 ? 'post matches' : 'posts match' }} “{{ $filters['q'] }}”.</p>
                @endif

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($posts as $post)
                        <x-blog.card :post="$post" data-reveal />
                        @if($loop->iteration === 6 && $loop->count > 6)
                            <x-ads type="feed" placement="blog-index-grid" />
                        @endif
                    @endforeach
                </div>

                @if($lastPage > 1)
                    <nav aria-label="Pages" class="mt-10 flex items-center justify-between gap-4 text-sm">
                        @if($currentPage > 1)
                            <a href="{{ route('blog.index', $query + ['page' => $currentPage - 1]) }}" rel="prev" class="rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-slate-700 hover:border-slate-400">Newer posts</a>
                        @else
                            <span></span>
                        @endif
                        <span class="text-slate-500">Page {{ $currentPage }} of {{ $lastPage }}</span>
                        @if($currentPage < $lastPage)
                            <a href="{{ route('blog.index', $query + ['page' => $currentPage + 1]) }}" rel="next" class="rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-slate-700 hover:border-slate-400">Older posts</a>
                        @else
                            <span></span>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </section>

    <x-ads type="multiplex" placement="blog-index-bottom" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" />
</x-app-layout>

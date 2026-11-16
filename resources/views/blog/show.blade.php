@php
    $seo = $post['seo'] ?? [];
    $image = $post['featured_image'] ?? null;
    $ogImage = $seo['og_image'] ?? null;
    $published = filled($post['published_at'] ?? null) ? \Illuminate\Support\Carbon::parse($post['published_at']) : null;
    $updated = filled($post['updated_at'] ?? null) ? \Illuminate\Support\Carbon::parse($post['updated_at']) : null;
    $canonical = $seo['canonical_url'] ?? route('blog.show', $post['slug']);

    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post['title'],
        'description' => $seo['description'] ?? $post['excerpt'] ?? null,
        'image' => $seo['og_image_url'] ?? null,
        'datePublished' => $published?->toIso8601String(),
        'dateModified' => $updated?->toIso8601String(),
        'author' => filled($post['author']['name'] ?? null) ? ['@type' => 'Person', 'name' => $post['author']['name']] : null,
        'publisher' => ['@type' => 'Organization', 'name' => 'SolveKit', 'url' => url('/')],
        'mainEntityOfPage' => $canonical,
    ]);
@endphp

<x-app-layout
    :title="($seo['title'] ?? $post['title']).' | SolveKit Blog'"
    :description="$seo['description'] ?? $post['excerpt'] ?? ''"
    :canonical="$canonical"
    :image="$seo['og_image_url'] ?? null"
    :imageAlt="$ogImage['alt'] ?? null"
    :robots="($seo['noindex'] ?? false) ? 'noindex, follow' : 'index, follow'"
    ogType="article"
>
    @push('head')
        <link rel="alternate" type="application/rss+xml" title="SolveKit Blog" href="{{ route('blog.feed') }}">
        @if($published)
            <meta property="article:published_time" content="{{ $published->toIso8601String() }}">
        @endif
        @if($updated)
            <meta property="article:modified_time" content="{{ $updated->toIso8601String() }}">
        @endif
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endpush

    <article>
        <header class="relative isolate bg-slate-950 text-white">
            <div class="home-hero-grid pointer-events-none absolute inset-0 -z-10" aria-hidden="true"></div>
            <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:py-14">
                <nav aria-label="Breadcrumb" class="text-[13px] text-slate-400">
                    <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                    <span class="mx-1.5" aria-hidden="true">/</span>
                    <a href="{{ route('blog.index') }}" class="hover:text-white">Blog</a>
                    @if(filled($post['category']['slug'] ?? null))
                        <span class="mx-1.5" aria-hidden="true">/</span>
                        <a href="{{ route('blog.index', ['category' => $post['category']['slug']]) }}" class="hover:text-white">{{ $post['category']['name'] }}</a>
                    @endif
                </nav>
                <h1 class="home-rise mt-4 text-3xl font-bold leading-tight tracking-tight sm:text-4xl">{{ $post['title'] }}</h1>
                @if(filled($post['excerpt'] ?? null))
                    <p class="home-rise home-rise-1 mt-4 text-lg leading-8 text-slate-300">{{ $post['excerpt'] }}</p>
                @endif
                <p class="home-rise home-rise-2 mt-5 text-sm text-slate-400">
                    @if(filled($post['author']['name'] ?? null))
                        <span class="text-slate-200">{{ $post['author']['name'] }}</span>
                        <span aria-hidden="true"> · </span>
                    @endif
                    @if($published)
                        <time datetime="{{ $published->toIso8601String() }}">{{ $published->format('j F Y') }}</time>
                        <span aria-hidden="true"> · </span>
                    @endif
                    {{ (int) ($post['reading_time_minutes'] ?? 1) }} min read
                </p>
            </div>
        </header>

        <div class="bg-white">
            <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:py-12">
                @if($image)
                    <figure class="mb-8">
                        <img
                            src="{{ $image['url'] }}"
                            @if(filled($image['srcset'] ?? null)) srcset="{{ $image['srcset'] }}" sizes="(min-width: 768px) 720px, 100vw" @endif
                            @if(filled($image['width'] ?? null) && filled($image['height'] ?? null)) width="{{ $image['width'] }}" height="{{ $image['height'] }}" @endif
                            alt="{{ $image['alt'] ?? '' }}"
                            fetchpriority="high"
                            class="w-full rounded-xl bg-slate-100"
                        >
                    </figure>
                @endif

                {{-- Sanitised HTML from DD Management (see its API guide); every other field on this page is escaped. --}}
                <div class="blog-content">
                    {!! $post['content'] ?? '' !!}
                </div>

                <x-ads type="in-article" placement="blog-post-after-content" class="mt-10" />

                @if(! empty($post['tags']))
                    <ul class="mt-10 flex flex-wrap gap-2" aria-label="Tags">
                        @foreach($post['tags'] as $tag)
                            <li><a href="{{ route('blog.index', ['tag' => $tag['slug']]) }}" class="inline-block rounded-lg border border-slate-200 px-3 py-1 text-[13px] text-slate-700 hover:border-primary-500 hover:text-primary-700">#{{ $tag['name'] }}</a></li>
                        @endforeach
                    </ul>
                @endif

                <aside class="mt-10 rounded-xl border border-slate-200 bg-slate-50 p-5">
                    <p class="text-sm font-semibold text-slate-900">Try it yourself</p>
                    <p class="mt-1 text-sm text-slate-600">Search {{ number_format(app(\App\Services\CalculatorCatalog::class)->total()) }} free calculators.</p>
                    <x-tool-search id="post-search" class="mt-3" />
                </aside>
            </div>
        </div>
    </article>

    @if($related !== [])
        <section aria-labelledby="more-posts" class="border-t border-slate-200 bg-slate-50 py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-baseline justify-between gap-4">
                    <h2 id="more-posts" class="text-xl font-bold tracking-tight text-slate-900">More from the blog</h2>
                    <a href="{{ route('blog.index') }}" class="text-sm font-semibold text-primary-700 hover:underline">All posts</a>
                </div>
                <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($related as $other)
                        <x-blog.card :post="$other" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-ads type="multiplex" placement="blog-post-bottom" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" />
</x-app-layout>

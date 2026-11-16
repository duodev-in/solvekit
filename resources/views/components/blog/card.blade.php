@props(['post'])

@php
    $image = $post['featured_image'] ?? null;
    $published = filled($post['published_at'] ?? null) ? \Illuminate\Support\Carbon::parse($post['published_at']) : null;
@endphp

<article {{ $attributes->class(['home-card group relative flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white']) }}>
    @if($image)
        <img
            src="{{ $image['url'] }}"
            @if(filled($image['srcset'] ?? null)) srcset="{{ $image['srcset'] }}" sizes="(min-width: 1024px) 384px, (min-width: 640px) 50vw, 100vw" @endif
            @if(filled($image['width'] ?? null) && filled($image['height'] ?? null)) width="{{ $image['width'] }}" height="{{ $image['height'] }}" @endif
            alt="{{ $image['alt'] ?? '' }}"
            loading="lazy"
            decoding="async"
            class="aspect-[16/9] w-full bg-slate-100 object-cover"
        >
    @else
        <div class="flex aspect-[16/9] w-full items-center justify-center bg-slate-900" aria-hidden="true">
            <svg class="h-10 w-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10l6 6v8a2 2 0 01-2 2zM7 9h5M7 13h10M7 17h10"/></svg>
        </div>
    @endif

    <div class="flex flex-1 flex-col p-5">
        @if(filled($post['category']['name'] ?? null))
            <p class="text-xs font-semibold uppercase tracking-wide text-primary-700">{{ $post['category']['name'] }}</p>
        @endif
        <h3 class="mt-1 text-base font-semibold leading-6 text-slate-900">
            <a href="{{ route('blog.show', $post['slug']) }}" class="after:absolute after:inset-0 group-hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">{{ $post['title'] }}</a>
        </h3>
        @if(filled($post['excerpt'] ?? null))
            <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $post['excerpt'] }}</p>
        @endif
        <p class="mt-auto pt-4 text-xs text-slate-500">
            @if($published)
                <time datetime="{{ $published->toIso8601String() }}">{{ $published->format('j M Y') }}</time>
                <span aria-hidden="true"> · </span>
            @endif
            {{ (int) ($post['reading_time_minutes'] ?? 1) }} min read
        </p>
    </div>
</article>

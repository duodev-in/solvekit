@props(['title', 'description', 'heading', 'lede', 'robots' => 'index, follow'])

{{-- Shell for the public forms (contact, bug report, feature request) and report status pages. --}}
<x-app-layout :title="$title" :description="$description" :robots="$robots">
    <section class="relative isolate bg-slate-950 text-white">
        <div class="home-hero-grid pointer-events-none absolute inset-0 -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:py-12">
            <nav aria-label="Breadcrumb" class="text-[13px] text-slate-400">
                <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                <span class="mx-1.5" aria-hidden="true">/</span>
                <span class="text-slate-200" aria-current="page">{{ $heading }}</span>
            </nav>
            <h1 class="home-rise mt-4 text-3xl font-bold tracking-tight sm:text-4xl">{{ $heading }}</h1>
            <p class="home-rise home-rise-1 mt-3 text-base leading-7 text-slate-300">{{ $lede }}</p>
        </div>
    </section>

    <div class="bg-slate-50 py-10 lg:py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            {{ $slot }}
        </div>
    </div>
</x-app-layout>

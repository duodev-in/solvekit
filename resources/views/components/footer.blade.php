@php
    $catalog = app(\App\Services\CalculatorCatalog::class);
    $footerSections = $catalog->sections()->values();
    $legalLinks = collect(config('home.legal', []))->filter(fn ($url) => is_string($url) && $url !== '');
    $footerShowsBlog = app(\App\Services\Blog\Blog::class)->hasPosts();
@endphp

<footer class="border-t border-slate-200 bg-white">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-600">
                    <svg class="h-8 w-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                    <span class="text-xl font-bold text-slate-900">SolveKit</span>
                </a>
                <p class="mt-4 max-w-sm text-sm leading-6 text-slate-600">
                    {{ number_format($catalog->total()) }} free calculators and converters in {{ $footerSections->count() }} subjects. Each one explains how its answer is worked out.
                </p>
            </div>

            <nav aria-label="Calculator sections" class="lg:col-span-5">
                <h2 class="text-sm font-semibold text-slate-900">Calculators</h2>
                <ul class="mt-4 grid grid-cols-2 gap-x-6 gap-y-2 text-sm text-slate-600 sm:grid-cols-3">
                    @foreach($footerSections as $footerSection)
                        <li><a href="{{ $footerSection['url'] }}" class="transition-colors duration-200 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">{{ $footerSection['title'] }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <nav aria-label="Support" class="lg:col-span-3">
                <h2 class="text-sm font-semibold text-slate-900">SolveKit</h2>
                <ul class="mt-4 space-y-2 text-sm text-slate-600">
                    @if($footerShowsBlog)
                        <li><a href="{{ route('blog.index') }}" class="transition-colors duration-200 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Blog</a></li>
                    @endif
                    <li><a href="{{ \App\Support\DdHelp::home() }}" class="transition-colors duration-200 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Help</a></li>
                    <li><a href="{{ route('contact.create') }}" class="transition-colors duration-200 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Contact us</a></li>
                    <li><a href="{{ \App\Support\DdHelp::feedback('feature') }}" class="transition-colors duration-200 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Request a calculator</a></li>
                    <li><a href="{{ \App\Support\DdHelp::feedback('bug') }}" class="transition-colors duration-200 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Report a bug</a></li>
                </ul>
            </nav>
        </div>

        <div class="mt-10 flex flex-col gap-3 border-t border-slate-200 pt-6 text-sm text-slate-600 md:flex-row md:items-center md:justify-between">
            <p>&copy; {{ date('Y') }} SolveKit. All rights reserved.</p>
            @if($legalLinks->isNotEmpty())
                <ul class="flex flex-wrap gap-x-5 gap-y-2">
                    @foreach($legalLinks as $label => $url)
                        <li><a href="{{ $url }}" rel="noopener" class="transition-colors duration-200 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">{{ $label }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</footer>

<button id="backToTop" class="invisible fixed bottom-6 right-6 z-40 rounded-lg bg-slate-900 p-3 text-white opacity-0 shadow-lg transition-all duration-200 hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600" aria-label="Back to top">
    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path>
    </svg>
</button>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const backToTopButton = document.getElementById('backToTop');

    if (! backToTopButton) {
        return;
    }

    window.addEventListener('scroll', () => {
        const show = window.scrollY > 600;

        backToTopButton.classList.toggle('opacity-0', ! show);
        backToTopButton.classList.toggle('invisible', ! show);
    }, { passive: true });

    backToTopButton.addEventListener('click', () => {
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
    });
});
</script>
@endpush

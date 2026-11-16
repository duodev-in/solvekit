{{--
    "How is SolveKit working for you?" 1-5 stars, then an optional comment. Rendered hidden on calculator
    pages; resources/js/site/rating.js shows it after results from several different calculators.
    Posts to ratings.store / ratings.comment. No IP address or user agent is stored.
--}}
<section
    data-site-rating
    hidden
    aria-labelledby="site-rating-title"
    data-store-url="{{ route('ratings.store', [], false) }}"
    data-comment-url="{{ route('ratings.comment', ['rating' => 0], false) }}"
    class="rating-card fixed inset-x-3 bottom-3 z-40 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-800 shadow-2xl shadow-slate-900/20 sm:inset-x-auto sm:left-6 sm:bottom-6 sm:w-[22rem]"
>
    <input type="text" name="website" data-rating-hp tabindex="-1" autocomplete="off" aria-hidden="true" class="hidden">

    <div class="flex items-start justify-between gap-3">
        <h2 id="site-rating-title" class="font-semibold text-slate-900">How is SolveKit working for you?</h2>
        <button type="button" data-rating-close class="-m-1 rounded p-1 text-slate-400 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-primary-600">
            <span class="sr-only">Close</span>
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <div data-step="rate" class="mt-3">
        <div role="group" aria-label="Rate SolveKit from 1 to 5 stars" class="rating-stars flex gap-1">
            @foreach(range(1, 5) as $value)
                <button type="button" data-star="{{ $value }}" class="rating-star rounded-md p-1 focus-visible:outline-2 focus-visible:outline-primary-600 disabled:opacity-60">
                    <span class="sr-only">{{ $value }} {{ $value === 1 ? 'star' : 'stars' }}</span>
                    <svg class="h-8 w-8" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8L1.5 7.7l5.9-.9L10 1.5z"/></svg>
                </button>
            @endforeach
        </div>
        <p class="mt-2 text-xs text-slate-500">Anonymous. It takes one tap.</p>
    </div>

    <form data-step="comment" hidden novalidate class="mt-3 space-y-2">
        <p data-chosen class="sr-only" role="status"></p>
        <label for="site-rating-comment" class="block font-medium text-slate-800">
            <span data-label-high>Thanks! What do you like, or what could be better?</span>
            <span data-label-low hidden>Sorry about that. What went wrong or what is missing?</span>
        </label>
        <textarea id="site-rating-comment" rows="3" maxlength="500" aria-describedby="site-rating-count" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30"></textarea>
        <div class="flex items-center gap-2">
            <p id="site-rating-count" data-count class="flex-1 text-xs tabular-nums text-slate-500">0 / 500</p>
            <button type="button" data-skip class="rounded-lg px-3 py-1.5 font-medium text-slate-600 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-primary-600">Skip</button>
            <button type="submit" class="rounded-lg bg-primary-600 px-3 py-1.5 font-semibold text-white hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:opacity-60">Send</button>
        </div>
    </form>

    <p data-step="thanks" hidden role="status" class="mt-2 font-medium text-emerald-700">Thank you for the feedback.</p>
    <p data-error hidden role="alert" class="mt-2 text-red-600">That did not go through. Please try again.</p>
</section>

@extends('superadmin.layout.app')

@section('title', 'Ratings | SolveKit')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-zinc-200 pb-5 dark:border-zinc-800">
        <div>
            <p class="text-sm font-medium text-zinc-500">Visitor feedback</p>
            <h1 class="mt-1 text-3xl font-semibold">Ratings</h1>
        </div>
        <span class="text-sm text-zinc-500">{{ number_format($total) }} ratings, {{ number_format($lastThirtyDays) }} in the last 30 days</span>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-[16rem_1fr]">
        <div class="border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-sm text-zinc-500">Average</p>
            <p class="mt-2 text-4xl font-semibold tabular-nums">{{ $average !== null ? number_format($average, 2) : '–' }}<span class="text-lg font-normal text-zinc-500"> / 5</span></p>
        </div>

        <div class="border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-sm text-zinc-500">Breakdown</p>
            <dl class="mt-3 space-y-2">
                @foreach($distribution as $value => $count)
                    <div class="grid grid-cols-[4.5rem_1fr_3rem] items-center gap-3 text-sm">
                        <dt>
                            <a href="{{ route('admin.site-ratings.index', ['stars' => $value]) }}" class="text-zinc-700 hover:text-primary-600 dark:text-zinc-200">{{ $value }} {{ $value === 1 ? 'star' : 'stars' }}</a>
                        </dt>
                        <dd class="h-2 bg-zinc-100 dark:bg-zinc-800" aria-hidden="true">
                            <div class="h-2 bg-amber-400" style="width: {{ $total > 0 ? round($count / $total * 100, 1) : 0 }}%"></div>
                        </dd>
                        <dd class="text-right tabular-nums text-zinc-600 dark:text-zinc-300">{{ $count }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>

    <form method="GET" class="mt-6 flex flex-wrap items-end gap-3">
        <div class="w-44">
            <flux:select name="stars" label="Stars">
                <option value="">All</option>
                @foreach(range(5, 1) as $value)
                    <option value="{{ $value }}" @selected($stars === $value)>{{ $value }}</option>
                @endforeach
            </flux:select>
        </div>
        <label class="flex items-center gap-2 pb-2 text-sm text-zinc-700 dark:text-zinc-200">
            <input type="checkbox" name="with_comment" value="1" @checked($withComment)>
            With a comment
        </label>
        <flux:button type="submit" variant="outline">Filter</flux:button>
    </form>

    <div class="mt-6 overflow-x-auto border-y border-zinc-200 dark:border-zinc-800">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="border-b border-zinc-200 text-xs uppercase tracking-wide text-zinc-500 dark:border-zinc-800">
                <tr>
                    <th class="px-3 py-3 font-medium">Rating</th>
                    <th class="px-3 py-3 font-medium">Comment</th>
                    <th class="px-3 py-3 font-medium">Calculator</th>
                    <th class="px-3 py-3 text-right font-medium">Calculators used</th>
                    <th class="px-3 py-3 font-medium">When</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse($ratings as $rating)
                    <tr>
                        <td class="whitespace-nowrap px-3 py-3">
                            <span class="sr-only">{{ $rating->rating }} out of 5</span>
                            <span aria-hidden="true" class="inline-flex gap-0.5">
                                @foreach(range(1, 5) as $value)
                                    <svg class="h-4 w-4 {{ $value <= $rating->rating ? 'text-amber-400' : 'text-zinc-300 dark:text-zinc-700' }}" viewBox="0 0 20 20" fill="currentColor"><path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8L1.5 7.7l5.9-.9L10 1.5z"/></svg>
                                @endforeach
                            </span>
                        </td>
                        <td class="max-w-md px-3 py-3 text-zinc-700 dark:text-zinc-200">
                            @if($rating->comment)
                                <p class="whitespace-pre-line break-words">{{ $rating->comment }}</p>
                            @else
                                <span class="text-zinc-400">No comment</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-zinc-600 dark:text-zinc-300">
                            @if($rating->tool_path)
                                <a href="{{ url($rating->tool_path) }}" class="break-all text-primary-600 hover:text-primary-700" target="_blank" rel="noopener">{{ $rating->tool_path }}</a>
                            @else
                                <span class="text-zinc-400">Unknown</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-right tabular-nums text-zinc-600 dark:text-zinc-300">{{ $rating->calculators_used }}</td>
                        <td class="whitespace-nowrap px-3 py-3 text-zinc-500" title="{{ $rating->created_at?->toDateTimeString() }}">{{ $rating->created_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-12 text-center text-zinc-500">No ratings yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($ratings->hasPages())
        <div class="mt-5">{{ $ratings->links() }}</div>
    @endif
@endsection

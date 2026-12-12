@extends('superadmin.layout.app')

@section('title', 'Dashboard | SolveKit')

@section('content')
    @php
        $kpis = [
            ['label' => 'Managed users', 'value' => $userCount, 'accent' => '#0984e2', 'href' => route('admin.users.index')],
            ['label' => 'Active users', 'value' => $activeUserCount, 'accent' => '#10b981', 'href' => route('admin.users.index')],
            ['label' => 'Ratings', 'value' => $ratingCount, 'accent' => '#f59e0b', 'href' => route('admin.site-ratings.index')],
            ['label' => 'Average rating', 'value' => $ratingAverage !== null ? number_format($ratingAverage, 2).' / 5' : 'None yet', 'accent' => '#8b5cf6', 'href' => route('admin.site-ratings.index')],
        ];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-zinc-500">Administration</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight">Dashboard</h1>
        </div>
    </div>

    <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach($kpis as $kpi)
            <a href="{{ $kpi['href'] }}" style="border-left-color: {{ $kpi['accent'] }};" class="border border-l-4 border-zinc-200 bg-white p-5 shadow-sm transition hover:border-zinc-300 dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-sm text-zinc-500">{{ $kpi['label'] }}</p>
                <p class="mt-3 text-4xl font-semibold tracking-tight">{{ $kpi['value'] }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-[1.5fr_1fr]">
        <div class="space-y-6">
            <div class="border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Recent audit activity</h2>
                    <span class="text-xs uppercase tracking-wide text-zinc-500">Live</span>
                </div>

                <div class="space-y-4">
                    @forelse($recentAuditLogs as $log)
                        <div class="flex items-start gap-3 border-b border-zinc-100 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-950/60">
                            <div class="mt-0.5 flex h-8 w-8 items-center justify-center rounded-full bg-zinc-200 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                {{ strtoupper(substr($log->event ?? 'A', 0, 1)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100">
                                    {{ $log->user?->name ?? 'System' }} {{ $log->event }} {{ class_basename($log->auditable_type) }}
                                </p>
                                <p class="mt-1 text-xs text-zinc-500">
                                    {{ $log->created_at?->diffForHumans() ?? 'Recently' }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500">No activity has been recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-lg font-semibold">Sent to DD Management</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    Contact messages are handled in DD Management; bug reports and feature requests are filed on DD Help. This shows what is still waiting here.
                </p>
                @unless($ddManagementConfigured)
                    <p class="mt-3 border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                        No API token is set (DD_MANAGEMENT_API_TOKEN), so new submissions are kept here until one is.
                    </p>
                @endunless
                <table class="mt-4 w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-zinc-500">
                            <th class="py-2 font-medium">Form</th>
                            <th class="py-2 text-right font-medium">Waiting</th>
                            <th class="py-2 text-right font-medium">Failed</th>
                            <th class="py-2 text-right font-medium">Sent</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach($outbox as $label => $counts)
                            <tr>
                                <td class="py-2 text-zinc-700 dark:text-zinc-200">{{ $label }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $counts['pending'] }}</td>
                                <td class="py-2 text-right tabular-nums {{ $counts['failed'] > 0 ? 'font-semibold text-red-600' : '' }}">{{ $counts['failed'] }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $counts['sent'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-3 text-xs text-zinc-500">Failed rows can be sent again with <code>php artisan submissions:deliver --failed</code> once the cause is fixed.</p>
            </div>
        </div>
    </div>
@endsection

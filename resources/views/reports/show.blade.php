@php
    $isBug = $report->feedbackType() === 'bug';
    $status = $item['status_label'] ?? null;
    $closedStatuses = ['fixed', 'wont_fix', 'duplicate', 'shipped', 'declined'];
    $isClosed = in_array($item['status'] ?? '', $closedStatuses, true);
    $messages = collect($item['messages'] ?? []);
    $canComment = $item !== null;
@endphp

<x-form-page
    :title="$kind.' status | SolveKit'"
    description="The status of your report."
    :heading="$kind"
    :lede="$report->displayTitle()"
    robots="noindex, nofollow"
>
    @if(session('reportCreated'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-5" role="status">
            <p class="text-base font-semibold text-emerald-900">Thank you. We received your {{ $isBug ? 'report' : 'request' }}.</p>
            <p class="mt-1 text-sm leading-6 text-emerald-800">
                <strong>Bookmark this page now.</strong> Its address is private and it is the only way back to your {{ $isBug ? 'report' : 'request' }}: here you can see its status, read our replies and add details.
                @if(filled($report->email))
                    We will also email you when the status changes.
                @endif
            </p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <input type="text" readonly value="{{ url()->current() }}" aria-label="Private address of this page" class="min-w-0 flex-1 rounded-lg border border-emerald-300 bg-white px-3 py-2 font-mono text-[13px] text-slate-700" onclick="this.select()">
                <button type="button" data-copy-url="{{ url()->current() }}" class="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">Copy link</button>
            </div>
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white">
        <dl class="grid grid-cols-1 divide-y divide-slate-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            <div class="px-5 py-4">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Reference</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $report->reference ?? 'Being assigned' }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-1 text-sm font-semibold">
                    @if($status)
                        <span class="inline-flex items-center gap-1.5 {{ $isClosed ? 'text-slate-700' : 'text-primary-700' }}">
                            <span class="h-2 w-2 rounded-full {{ $isClosed ? 'bg-slate-400' : 'bg-primary-600' }}" aria-hidden="true"></span>
                            {{ $status }}
                        </span>
                    @elseif($report->delivery_status === 'failed')
                        <span class="text-amber-700">Received, waiting for review</span>
                    @else
                        <span class="text-slate-700">Received</span>
                    @endif
                </dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Sent</dt>
                <dd class="mt-1 text-sm text-slate-700"><time datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->format('j M Y') }}</time></dd>
            </div>
        </dl>
    </div>

    @if($loadFailed)
        <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">The latest status could not be loaded right now. Please check again in a few minutes.</p>
    @elseif($item === null)
        <p class="mt-4 text-sm text-slate-600">Your {{ $isBug ? 'report' : 'request' }} is saved. It gets a reference number shortly, and our replies will appear here.</p>
    @endif

    @if($messages->isNotEmpty())
        <section aria-labelledby="conversation-title" class="mt-8">
            <h2 id="conversation-title" class="text-lg font-semibold text-slate-900">Conversation</h2>
            <ol class="mt-4 space-y-4">
                @foreach($messages as $message)
                    @php $fromStaff = ($message['type'] ?? '') === 'staff'; @endphp
                    <li class="rounded-xl border p-4 {{ $fromStaff ? 'border-primary-200 bg-primary-50' : 'border-slate-200 bg-white' }}">
                        <p class="flex flex-wrap items-baseline justify-between gap-2 text-[13px]">
                            <span class="font-semibold text-slate-900">{{ $fromStaff ? 'SolveKit team' : 'You' }}</span>
                            @if(filled($message['created_at'] ?? null))
                                <time class="text-slate-500" datetime="{{ $message['created_at'] }}">{{ \Illuminate\Support\Carbon::parse($message['created_at'])->format('j M Y, H:i') }}</time>
                            @endif
                        </p>
                        <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $message['body'] ?? '' }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if($canComment)
        <form method="POST" action="{{ route('reports.comments.store', $token) }}" class="mt-8 space-y-4 rounded-xl border border-slate-200 bg-white p-5">
            @csrf
            <x-form.field name="message" label="Add details" required :rows="4" maxlength="10000" hint="Anything that helps: other values that fail, your browser, or a reply to our question." />
            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Add comment</button>
            </div>
        </form>
    @endif

    <p class="mt-8 text-[13px] text-slate-500">Anyone with this page's address can read it, so share it only with people you trust.</p>
</x-form-page>

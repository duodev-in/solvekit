<x-form-page
    title="Contact us | SolveKit"
    description="Send the SolveKit team a message. We reply by email."
    heading="Contact us"
    lede="Questions, partnerships or anything else. We reply by email."
>
    <div class="mb-6 grid gap-3 sm:grid-cols-2">
        <a href="{{ \App\Support\DdHelp::feedback('bug') }}" class="home-card rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm font-semibold text-slate-900">Found a wrong answer?</p>
            <p class="mt-0.5 text-[13px] text-slate-600">Report a bug on DD Help, our help centre, and follow the fix there.</p>
        </a>
        <a href="{{ \App\Support\DdHelp::feedback('feature') }}" class="home-card rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm font-semibold text-slate-900">Missing a calculator?</p>
            <p class="mt-0.5 text-[13px] text-slate-600">Request it on DD Help and follow your request.</p>
        </a>
    </div>

    <form method="POST" action="{{ route('contact.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-8" novalidate>
        @csrf
        <x-form.honeypot />

        <div class="grid gap-6 sm:grid-cols-2">
            <x-form.field name="name" label="Name" required maxlength="120" autocomplete="name" />
            <x-form.field name="email" type="email" label="Email" required maxlength="255" autocomplete="email" />
        </div>
        <x-form.field name="subject" label="Subject" required maxlength="255" />
        <x-form.field name="message" label="Message" required :rows="6" maxlength="5000" />

        <div class="flex justify-end border-t border-slate-100 pt-6">
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-5 py-3 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Send message</button>
        </div>
    </form>
</x-form-page>

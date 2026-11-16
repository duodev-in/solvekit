<x-form-page
    title="Request a calculator | SolveKit"
    description="Ask for a calculator or feature SolveKit does not have yet. You get a private page to follow your request."
    heading="Request a calculator"
    lede="Missing a calculator, or a feature in one? Tell us what you need it for. You will get a private page to follow your request."
>
    <form method="POST" action="{{ route('feature-request.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-8" novalidate>
        @csrf
        <x-form.honeypot />

        <x-form.field name="title" label="Calculator or feature" required maxlength="200" placeholder="For example: Solar panel payback calculator" />
        <x-form.field name="description" label="What should it do?" required :rows="5" maxlength="10000" hint="The values you would enter and what you want it to work out." />
        <x-form.field name="use_case" label="What would you use it for?" :rows="3" maxlength="5000" hint="The problem it would solve for you helps us get it right." />

        <x-form.choice name="importance" legend="How much would it help you?" :options="\App\Models\FeatureRequest::IMPORTANCE" selected="medium" />

        <div class="border-t border-slate-100 pt-6">
            <p class="text-sm font-medium text-slate-800">Want an email when it ships?</p>
            <p class="mt-0.5 text-[13px] text-slate-500">Optional. We only use it for this request.</p>
            <div class="mt-3 grid gap-6 sm:grid-cols-2">
                <x-form.field name="name" label="Name" maxlength="120" autocomplete="name" />
                <x-form.field name="email" type="email" label="Email" maxlength="255" autocomplete="email" />
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[13px] text-slate-500">Found a wrong answer instead? <a href="{{ route('report-bug.create') }}" class="font-medium text-primary-700 hover:underline">Report a bug</a>.</p>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-5 py-3 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Send request</button>
        </div>
    </form>
</x-form-page>

<x-form-page
    title="Report a bug | SolveKit"
    description="Tell the SolveKit team about a wrong answer or a problem with a calculator. You get a private page to follow the fix."
    heading="Report a bug"
    lede="Found a wrong answer or something that does not work? Tell us how to see it, and you will get a private page to follow what happens."
>
    <form method="POST" action="{{ route('report-bug.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-8" novalidate>
        @csrf
        <x-form.honeypot />

        <x-form.field name="page_url" type="url" label="Page with the problem" :value="$pageUrl" placeholder="https://solvekit.duodev.in/…" hint="Filled in for you when you come from a calculator." maxlength="2048" />
        <x-form.field name="subject" label="Summary" required maxlength="200" placeholder="For example: Mortgage calculator total interest is too high" />
        <x-form.field name="description" label="What happened?" required :rows="4" maxlength="10000" />
        <x-form.field name="steps" label="How can we see it?" required :rows="4" maxlength="5000" hint="The values you entered and what you clicked, one step per line." :placeholder="implode(PHP_EOL, ['1. Enter a loan of 200000', '2. Set the rate to 6.5%', '3. Look at Total interest'])" />

        <div class="grid gap-6 sm:grid-cols-2">
            <x-form.field name="expected_result" label="What did you expect?" :rows="3" maxlength="5000" />
            <x-form.field name="actual_result" label="What did you get instead?" :rows="3" maxlength="5000" />
        </div>

        <x-form.choice name="severity" legend="How much does it get in the way?" :options="['low' => 'A little', 'medium' => 'Somewhat', 'high' => 'A lot', 'critical' => 'Gives a wrong answer']" selected="medium" />

        <div class="border-t border-slate-100 pt-6">
            <p class="text-sm font-medium text-slate-800">Want an email when it is fixed?</p>
            <p class="mt-0.5 text-[13px] text-slate-500">Optional. We only use it for this report.</p>
            <div class="mt-3 grid gap-6 sm:grid-cols-2">
                <x-form.field name="name" label="Name" maxlength="120" autocomplete="name" />
                <x-form.field name="email" type="email" label="Email" maxlength="255" autocomplete="email" />
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[13px] text-slate-500">Have a question instead? <a href="{{ route('contact.create') }}" class="font-medium text-primary-700 hover:underline">Contact us</a>.</p>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-5 py-3 text-sm font-semibold text-white hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Send report</button>
        </div>
    </form>
</x-form-page>

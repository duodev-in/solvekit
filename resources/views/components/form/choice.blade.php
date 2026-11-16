@props(['name', 'legend', 'options', 'selected' => null])

{{-- A row of radio buttons styled as segments; options: [value => label]. --}}
<fieldset {{ $attributes }}>
    <legend class="text-sm font-medium text-slate-800">{{ $legend }}</legend>
    <div class="mt-1.5 flex flex-wrap gap-2">
        @foreach($options as $value => $label)
            <label class="cursor-pointer">
                <input type="radio" name="{{ $name }}" value="{{ $value }}" class="peer sr-only" @checked(old($name, $selected) === $value)>
                <span class="inline-block rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-700 transition-colors peer-checked:border-primary-600 peer-checked:bg-primary-600 peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary-600 hover:border-slate-400">{{ $label }}</span>
            </label>
        @endforeach
    </div>
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</fieldset>

@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'rows' => null,
    'maxlength' => null,
    'placeholder' => null,
    'autocomplete' => null,
])

@php
    $id = 'field-'.$name;
    $hintId = $hint ? $id.'-hint' : null;
    $errorId = $errors->has($name) ? $id.'-error' : null;
    $describedBy = trim(($hintId ?? '').' '.($errorId ?? '')) ?: null;
    $classes = 'mt-1.5 block w-full rounded-lg border bg-white px-3 py-2.5 text-[15px] text-slate-900 placeholder:text-slate-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 '.($errors->has($name) ? 'border-red-400' : 'border-slate-300');
@endphp

<div {{ $attributes }}>
    <label for="{{ $id }}" class="block text-sm font-medium text-slate-800">
        {{ $label }}
        @unless($required)
            <span class="font-normal text-slate-500">(optional)</span>
        @endunless
    </label>
    @if($hint)
        <p id="{{ $hintId }}" class="mt-0.5 text-[13px] text-slate-500">{{ $hint }}</p>
    @endif

    @if($rows)
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if($maxlength) maxlength="{{ $maxlength }}" @endif @if($placeholder) placeholder="{{ $placeholder }}" @endif @if($required) required @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($errorId) aria-invalid="true" @endif class="{{ $classes }}">{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}" @if($maxlength) maxlength="{{ $maxlength }}" @endif @if($placeholder) placeholder="{{ $placeholder }}" @endif @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif @if($required) required @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($errorId) aria-invalid="true" @endif class="{{ $classes }}">
    @endif

    @error($name)
        <p id="{{ $errorId }}" class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

@props(['name', 'label', 'type' => 'text', 'autocomplete'])

@php($previousValue = old($name))

<div>
    <label for="{{ $name }}" class="block text-sm font-semibold text-slate-900">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        autocomplete="{{ $autocomplete }}"
        @if ($type !== 'password' && is_string($previousValue)) value="{{ $previousValue }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class('mt-1 block min-h-[44px] w-full rounded-xl border border-slate-300 bg-white px-3 text-base text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand') }}
        required
    >
    @error($name)
        <p id="{{ $name }}-error" class="mt-1 text-sm text-critical" role="alert">{{ $message }}</p>
    @enderror
</div>

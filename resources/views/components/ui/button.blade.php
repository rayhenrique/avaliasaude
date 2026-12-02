@props(['variant' => 'primary'])

<button {{ $attributes->class(['ui-btn', 'ui-btn-' . $variant])->merge(['type' => 'button']) }}>{{ $slot }}</button>

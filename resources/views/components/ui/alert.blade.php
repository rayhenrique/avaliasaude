@props(['variant' => 'error'])

<p {{ $attributes->class(['ui-alert', 'ui-alert-' . $variant])->merge(['role' => $variant === 'error' ? 'alert' : 'status']) }}>{{ $slot }}</p>

@props(['tone' => null])

<span {{ $attributes->class(['ui-badge', 'ui-badge-' . $tone => $tone !== null]) }}>{{ $slot }}</span>

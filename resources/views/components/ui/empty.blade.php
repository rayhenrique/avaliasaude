@props(['title' => 'Nenhum registro encontrado', 'icon' => 'list'])

<div {{ $attributes->class('ui-empty') }}>
    <span class="ui-icon-tile"><x-ui.icon :name="$icon" /></span>
    <h2 class="text-base font-bold">{{ $title }}</h2>
    @if ($slot->isNotEmpty())<p class="max-w-md text-sm">{{ $slot }}</p>@endif
</div>

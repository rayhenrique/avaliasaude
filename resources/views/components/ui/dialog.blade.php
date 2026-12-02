@props(['title', 'headingId', 'reference' => 'dialog', 'dynamicTitle' => false])

<dialog x-ref="{{ $reference }}" aria-labelledby="{{ $headingId }}" {{ $attributes->class('ui-dialog') }}>
    <div class="ui-dialog-inner">
        <header class="flex items-start justify-between gap-4">
            <h2 id="{{ $headingId }}" class="text-xl font-extrabold" @if ($dynamicTitle) x-text="dialogTitle" @endif>{{ $title }}</h2>
            <form method="dialog">
                <button type="submit" class="ui-icon-button" aria-label="Fechar"><x-ui.icon name="close" /></button>
            </form>
        </header>
        {{ $slot }}
    </div>
</dialog>

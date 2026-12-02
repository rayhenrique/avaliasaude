@props(['release', 'public' => false])

<div x-data="releaseNotice(@js($public ? null : route('releases.mark-read', $release)), @js(! $public))" @release-preview.window="open()">
    <x-ui.dialog title="Novidades do Sistema" heading-id="release-notice-title" reference="notice" data-release-notice="{{ $release->id }}">
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="ui-badge ui-badge-good">{{ $release->version }}</span>
            <span class="text-sm text-slate-600">{{ $release->published_at?->format('d/m/Y') }}</span>
        </div>
        <h3 class="mt-5 text-lg font-bold">{{ $release->title }}</h3>
        <p class="mt-2 whitespace-pre-line">{{ $release->summary }}</p>
        <ul class="mt-5 grid gap-3">
            @foreach ($release->changes ?? [] as $change)
                @php($labels = ['new' => ['Novidade', 'highlight'], 'improved' => ['Melhoria', 'good'], 'fixed' => ['Correção', 'warning']])
                @if (isset($labels[$change['type'] ?? '']))
                    <li class="flex flex-wrap items-start gap-2">
                        <span class="ui-badge ui-badge-{{ $labels[$change['type']][1] }}">{{ $labels[$change['type']][0] }}</span>
                        <span class="min-w-0 flex-1 break-words">{{ $change['text'] ?? '' }}</span>
                    </li>
                @endif
            @endforeach
        </ul>
        <p x-show="error" x-text="error" role="alert" class="ui-alert ui-alert-error mt-4"></p>
        <div class="mt-6 flex justify-end">
            @if ($public)
                <form method="dialog"><button type="submit" class="ui-btn ui-btn-primary">Fechar</button></form>
            @else
                <button type="button" class="ui-btn ui-btn-primary" @click="markRead()" :disabled="busy">Entendi</button>
            @endif
        </div>
    </x-ui.dialog>
</div>

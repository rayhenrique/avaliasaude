<div x-data="recordModule(@js($config))" @release-read.window="load(pagination.current_page)">
    <x-ui.alert variant="error" class="mb-4" x-show="problem" x-text="problem" x-cloak />
    <x-ui.loading x-show="loading" x-cloak>Carregando histórico…</x-ui.loading>
    <x-ui.empty title="Nenhuma versão publicada" icon="sparkles" x-show="!loading && !problem && !rows.length" x-cloak>
        As versões aparecem aqui após a sincronização com o GitHub.
    </x-ui.empty>

    <div class="grid gap-3" x-show="!loading && rows.length" x-cloak>
        <template x-for="(row, index) in rows" :key="row.id">
            <article class="ui-card grid min-w-0 gap-3 p-4 sm:grid-cols-[1fr_auto] sm:items-center sm:p-5">
                <div class="min-w-0">
                    <div class="mb-2 flex flex-wrap items-center gap-2 text-sm">
                        <x-ui.badge tone="good" class="tabular-nums" x-text="row.version" />
                        <x-ui.badge tone="neutral" x-show="pagination.current_page === 1 && index === 0">Mais recente</x-ui.badge>
                        <time :datetime="row.published_at" class="tabular-nums" x-text="formatDate(row.published_at)"></time>
                        <span x-text="row.read ? 'Lida' : 'Não lida'"></span>
                    </div>
                    <h2 class="text-lg font-bold wrap-anywhere" x-text="row.title"></h2>
                    <p class="mt-1 whitespace-pre-wrap wrap-anywhere" x-text="row.summary"></p>
                </div>
                <x-ui.button variant="secondary" class="justify-self-start" @click="detail(row)"
                    x-bind:aria-label="'Detalhes da versão ' + row.version">Ver detalhes</x-ui.button>
            </article>
        </template>
    </div>
    <x-ui.pagination />

    <x-ui.dialog title="Detalhes da versão" heading-id="version-dialog-title">
        <x-ui.alert variant="error" class="mt-4" x-show="dialogProblem" x-text="dialogProblem" />
        <div class="mt-4 grid min-w-0 gap-3" x-show="selected">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <x-ui.badge tone="good" class="tabular-nums" x-text="selected?.version" />
                <time :datetime="selected?.published_at" x-text="formatDate(selected?.published_at)"></time>
                <span x-text="selected?.read ? 'Lida' : 'Não lida'"></span>
            </div>
            <h3 class="text-lg font-bold wrap-anywhere" x-text="selected?.title"></h3>
            <p class="whitespace-pre-wrap wrap-anywhere" x-text="selected?.summary"></p>
            <ul class="grid gap-2">
                <template x-for="(change, index) in selected?.changes ?? []" :key="index">
                    <li class="flex flex-wrap items-start gap-2">
                        <x-ui.badge tone="good" x-text="changeLabel(change.type)" />
                        <span class="min-w-0 flex-1 wrap-anywhere" x-text="change.text"></span>
                    </li>
                </template>
            </ul>
            <details x-show="selected?.source_notes">
                <summary class="flex min-h-11 cursor-pointer items-center font-semibold">Notas originais</summary>
                <pre class="whitespace-pre-wrap wrap-anywhere text-sm" x-text="selected?.source_notes"></pre>
            </details>
            <a class="ui-btn ui-btn-secondary justify-self-start" x-show="selected?.github_tag_url?.startsWith('https://github.com/')"
                :href="selected?.github_tag_url?.startsWith('https://github.com/') ? selected.github_tag_url : null"
                target="_blank" rel="noopener noreferrer">Abrir release no GitHub</a>
        </div>
    </x-ui.dialog>
</div>

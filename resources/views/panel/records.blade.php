<div x-data="recordModule(@js($config))">
    @if (in_array($section, ['ajuda', 'versoes'], true) && ($config['canWrite'] ?? false))
        <div class="panel-tabs">
            <x-ui.button variant="secondary" @click="tab(false)" ::aria-pressed="!manage">Publicados</x-ui.button>
            <x-ui.button variant="secondary" @click="tab(true)" ::aria-pressed="manage">Gerenciar</x-ui.button>
        </div>
    @endif
    <x-ui.alert variant="success" class="mb-4" x-show="message" x-text="message" x-cloak></x-ui.alert>
    <x-ui.alert variant="error" class="mb-4" x-show="problem" x-text="problem" x-cloak></x-ui.alert>

    <x-ui.card>
        <div class="panel-tools" x-show="schema.search || canWrite" x-cloak>
            <form class="flex min-w-0 flex-1 flex-wrap items-end gap-3" @submit.prevent="load()" x-show="schema.search">
                <div class="panel-field min-w-44 flex-1">
                    <label class="ui-label" for="records-search">Buscar</label>
                    <input id="records-search" class="ui-input" type="search" x-model="filters.search" placeholder="{{ $section === 'funcionarios' ? 'Nome ou CPF' : 'Nome ou palavra-chave' }}" maxlength="120">
                </div>
                @if ($section === 'ajuda')
                    <div class="panel-field min-w-36 flex-1">
                        <label class="ui-label" for="article-category">Categoria</label>
                        <x-ui.input id="article-category"  x-model="filters.category" maxlength="80" />
                    </div>
                    <div class="panel-field min-w-36 flex-1">
                        <label class="ui-label" for="article-profile">Perfil</label>
                        <x-ui.select id="article-profile"  x-model="filters.target_role">
                            <option value="">Todos os disponíveis</option>
                            <template x-for="role in visibleRoles" :key="role">
                                <option :value="role" x-text="cell({ target_role: role }, 'target_role')"></option>
                            </template>
                        </x-ui.select>
                    </div>
                @endif
                <x-ui.button variant="secondary" type="submit" ::disabled="loading"><x-ui.icon name="search" /> Buscar</x-ui.button>
            </form>
            <x-ui.button variant="primary" class="ml-auto" @click="openEditor()" x-show="canWrite"><x-ui.icon name="plus" /> <span x-text="'Cadastrar ' + schema.singular"></span></x-ui.button>
        </div>

        <x-ui.loading x-show="loading">Carregando registros…</x-ui.loading>
        <div x-show="!loading && !problem && rows.length === 0" x-cloak>
            <x-ui.empty :title="match ($section) {
                'aprovacoes' => 'Nenhum cadastro pendente',
                'ajuda' => 'Nenhum artigo disponível',
                'versoes' => 'Nenhuma versão disponível',
                default => 'Nenhum registro encontrado',
            }" />
        </div>

        <div class="ui-table-wrap" x-show="!loading && rows.length" x-cloak>
            <x-ui.table>
                <caption class="sr-only">{{ $title }}</caption>
                <thead>
                    <tr><template x-for="item in columns" :key="item.key"><th scope="col" x-text="item.label"></th></template><th scope="col" class="text-right">Ações</th></tr>
                </thead>
                <tbody>
                    <template x-for="row in rows" :key="row.id">
                        <tr>
                            <template x-for="item in columns" :key="item.key">
                                <td :data-label="item.label">
                                    <span :class="badge(row, item.key) ? 'ui-badge ui-badge-' + badge(row, item.key) : 'break-words tabular-nums'" x-text="cell(row, item.key)"></span>
                                </td>
                            </template>
                            <td data-label="Ações">
                                <div class="panel-row-actions">
                                    @if ($section === 'aprovacoes')
                                        <x-ui.button variant="primary" @click="confirm('approve', row)">Aprovar</x-ui.button>
                                        <x-ui.button variant="secondary" @click="confirm('reject', row)">Rejeitar</x-ui.button>
                                    @else
                                        <x-ui.button variant="ghost" @click="detail(row)">Detalhes</x-ui.button>
                                        <x-ui.button variant="secondary" @click="openEditor(row)" x-show="canEdit(row)">Editar</x-ui.button>
                                        @if ($section === 'funcionarios')
                                            <a class="ui-btn ui-btn-secondary" :href="history(row)">Histórico</a>
                                            <x-ui.button variant="secondary" @click="confirm('deactivate', row)" x-show="canEdit(row) && row.is_active">Inativar</x-ui.button>
                                        @endif
                                        @if ($section === 'ciclos')
                                            <x-ui.button variant="primary" @click="confirm('open', row)" x-show="canEdit(row) && row.status === 'draft'">Abrir</x-ui.button>
                                            <x-ui.button variant="secondary" @click="confirm('close', row)" x-show="canEdit(row) && row.status === 'open'">Encerrar</x-ui.button>
                                        @endif
                                        @if ($section === 'questionarios')
                                            <x-ui.button variant="secondary" @click="editQuestions(row)">Perguntas</x-ui.button>
                                            <x-ui.button variant="secondary" @click="createDuplicate(row)" x-show="canWrite">Duplicar</x-ui.button>
                                        @endif
                                        @if ($section === 'versoes')
                                            <x-ui.button variant="primary" @click="confirm('publish', row)" x-show="canEdit(row) && !row.is_published">Publicar</x-ui.button>
                                        @endif
                                        @if ($config['canDelete'] ?? false)
                                            <x-ui.button variant="ghost" class="text-critical" @click="confirm('remove', row)">Excluir</x-ui.button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </x-ui.table>
        </div>
        <x-ui.pagination class="no-print" />
    </x-ui.card>

    <x-ui.dialog title="Detalhes" heading-id="record-dialog-title" :dynamic-title="true">
        <x-ui.alert variant="error" class="mt-3" x-show="dialogProblem" x-text="dialogProblem"></x-ui.alert>
        <div x-show="mode === 'detail'" class="mt-4">
            <dl class="panel-detail-grid">
                <template x-for="item in columns" :key="item.key">
                    <div><dt class="ui-label" x-text="item.label"></dt><dd class="break-words tabular-nums" x-text="selected ? cell(selected, item.key) : '—'"></dd></div>
                </template>
            </dl>
            @if ($section === 'ajuda')
                <p class="mt-5 whitespace-pre-wrap break-words" x-text="selected?.content ?? ''"></p>
                <div class="panel-options mt-5" x-show="selected">
                    <x-ui.button variant="secondary" @click="detail(adjacent(selected, -1))" ::disabled="!selected || !adjacent(selected, -1)">Artigo anterior</x-ui.button>
                    <x-ui.button variant="secondary" @click="detail(adjacent(selected, 1))" ::disabled="!selected || !adjacent(selected, 1)">Próximo artigo</x-ui.button>
                </div>
            @elseif ($section === 'versoes')
                <p class="mt-4 whitespace-pre-wrap break-words" x-text="selected?.summary ?? ''"></p>
                <ul class="mt-4 grid gap-2">
                    <template x-for="(change, index) in selected?.changes ?? []" :key="index">
                        <li class="flex items-start gap-2"><x-ui.badge tone="good" x-text="changeLabel(change.type)"></x-ui.badge><span class="break-words" x-text="change.text"></span></li>
                    </template>
                </ul>
                <x-ui.button variant="primary" class="mt-5" x-show="!manage && selected?.is_published && !selected?.read" @click="markRelease(selected)" ::disabled="busy">Marcar como lida</x-ui.button>
            @elseif ($section === 'questionarios')
                <ol class="mt-4 grid gap-2">
                    <template x-for="entry in selected?.questions ?? []" :key="entry.id">
                        <li class="flex gap-3"><span class="tabular-nums" x-text="entry.sort_order"></span><span class="break-words" x-text="entry.question_text"></span></li>
                    </template>
                </ol>
            @elseif ($section === 'funcionarios')
                <div class="mt-4"><p class="ui-label">Matrícula</p><p x-text="selected?.registration_number ?? '—'"></p></div>
            @endif
        </div>

        @if ($section !== 'aprovacoes')
            @include('panel.record-editor')
        @endif
        <form class="mt-4 grid gap-4" x-show="mode === 'confirm'" @submit.prevent="runAction()">
            <p class="break-words font-semibold text-slate-900" x-text="selected?.name ?? selected?.title ?? ''"></p>
            <p x-text="action?.text ?? ''"></p>
            @if ($section === 'aprovacoes')
                <div x-show="action?.kind === 'reject'">
                    <label class="ui-label" for="rejection-reason">Motivo (opcional)</label>
                    <textarea id="rejection-reason" class="ui-input" maxlength="255" rows="3" x-model="reason"></textarea>
                    <p class="mt-1 text-sm text-critical" x-text="fieldError('rejection_reason')"></p>
                </div>
            @endif
            <div class="panel-options">
                <x-ui.button variant="primary" type="submit" ::class="['reject', 'remove', 'close'].includes(action?.kind) ? 'ui-btn-danger' : ''" ::disabled="busy">Confirmar</x-ui.button>
                <x-ui.button variant="secondary" @click="$refs.dialog.close()">Cancelar</x-ui.button>
            </div>
        </form>
        @if ($section === 'questionarios')
            @include('panel.question-builder')
        @endif
    </x-ui.dialog>
</div>

<div x-data="reportModule(@js($config))">
    <x-ui.alert variant="error" class="mb-4" x-show="problem || message" x-text="problem || message" x-cloak></x-ui.alert>
    <x-ui.card>
        <form class="panel-tools no-print" @submit.prevent="apply()">
            <div class="panel-filter-grid w-full">
                @foreach (['evaluation_cycle_id' => ['Ciclo', 'cycles'], 'department_id' => ['Setor', 'departments'], 'job_title_id' => ['Cargo', 'jobs']] as $name => [$label, $list])
                    <div class="panel-field">
                        <label class="ui-label" for="report-{{ $name }}">{{ $label }}</label>
                        <x-ui.select id="report-{{ $name }}"  x-model="filters.{{ $name }}">
                            <option value="">Todos os disponíveis</option>
                            <template x-for="option in options.{{ $list }}" :key="option.id"><option :value="String(option.id)" x-text="option.name"></option></template>
                        </x-ui.select>
                    </div>
                @endforeach
                <div class="panel-field">
                    <label class="ui-label" for="report-classification">Classificação</label>
                    <x-ui.select id="report-classification"  x-model="filters.classification">
                        <option value="">Todas</option>
                        <template x-for="(label, key) in classificationNames" :key="key"><option :value="key" x-text="label"></option></template>
                    </x-ui.select>
                </div>
            </div>
            <div class="panel-field w-full max-w-lg">
                <label class="ui-label" for="report-search">Nome ou CPF</label>
                <x-ui.input id="report-search"  type="search" x-model="filters.search" maxlength="150" />
            </div>
            <div class="panel-options">
                <x-ui.button variant="primary" type="submit" ::disabled="loading"><x-ui.icon name="search" /> Filtrar</x-ui.button>
                <x-ui.button variant="secondary" @click="reset()" ::disabled="loading">Limpar</x-ui.button>
                <a class="ui-btn ui-btn-secondary" :href="exportUrl"><x-ui.icon name="download" /> CSV</a>
                <x-ui.button variant="secondary" @click="print()"><x-ui.icon name="print" /> Imprimir</x-ui.button>
            </div>
        </form>
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line p-4" x-show="employee !== null" x-cloak>
            <div><p class="ui-label">Histórico individual</p><p x-text="historyName"></p></div>
            <x-ui.button variant="secondary" class="no-print" @click="filterEmployee(null)">Voltar ao relatório</x-ui.button>
        </div>
        <x-ui.loading x-show="loading">Carregando relatório…</x-ui.loading>
        <div x-show="!loading && !problem && !rows.length" x-cloak><x-ui.empty title="Nenhuma avaliação encontrada" icon="chart">Selecione outros filtros ou aguarde o registro de avaliações.</x-ui.empty></div>
        <div class="ui-table-wrap" x-show="!loading && rows.length" x-cloak>
            <x-ui.table>
                <caption class="sr-only">Resultados filtrados de avaliações</caption>
                <thead><tr><th scope="col">Funcionário</th><th scope="col">Setor e cargo</th><th scope="col">Ciclo</th><th scope="col">Média</th><th scope="col">Classificação</th><th scope="col" class="no-print text-right">Ações</th></tr></thead>
                <tbody>
                    <template x-for="row in rows" :key="row.id">
                        <tr>
                            <td data-label="Funcionário" class="font-semibold" x-text="row.employee?.name ?? '—'"></td>
                            <td data-label="Setor e cargo"><span x-text="[row.department?.name, row.job_title?.name].filter(Boolean).join(' · ') || '—'"></span></td>
                            <td data-label="Ciclo" x-text="row.evaluation_cycle?.name ?? '—'"></td>
                            <td data-label="Média" class="tabular-nums" x-text="formatScore(row.average_score)"></td>
                            <td data-label="Classificação"><x-ui.badge ::class="'ui-badge-' + row.classification" x-text="classificationNames[row.classification] ?? '—'"></x-ui.badge></td>
                            <td data-label="Ações" class="no-print">
                                <div class="panel-row-actions">
                                    <x-ui.button variant="ghost" @click="details(row)">Detalhes</x-ui.button>
                                    <x-ui.button variant="secondary" x-show="employee === null" @click="filterEmployee(row.employee_id)">Histórico</x-ui.button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </x-ui.table>
        </div>
        <x-ui.pagination class="no-print" />
    </x-ui.card>
    <x-ui.dialog title="Detalhes da avaliação" heading-id="report-dialog-title">
        <x-ui.loading x-show="detailsLoading">Carregando detalhes…</x-ui.loading>
        <x-ui.alert variant="error" class="mt-4" x-show="detailsProblem" x-text="detailsProblem"></x-ui.alert>
        <div x-show="!detailsLoading && selected && !detailsProblem" class="mt-4">
            <p class="font-semibold text-slate-900" x-text="selected?.employee?.name ?? ''"></p>
            <p class="text-sm" x-text="formatDate(selected?.submitted_at, true)"></p>
            <p class="mt-2 tabular-nums" x-text="'Média oficial ' + formatScore(selected?.average_score)"></p>
            <template x-if="selected && !selected.questionnaires?.length">
                <section class="mt-4">
                    <h3 class="font-semibold">Respostas legadas</h3>
                    <ol class="mt-2 grid gap-2">
                        <template x-for="answer in selected.answers" :key="answer.id">
                            <li class="ui-card flex items-start justify-between gap-3 p-3"><span class="break-words" x-text="answer.question_text_snapshot"></span><strong class="tabular-nums" x-text="answer.score"></strong></li>
                        </template>
                    </ol>
                </section>
            </template>
            <template x-for="part in selected?.questionnaires ?? []" :key="part.id">
                <section class="mt-4 min-w-0 rounded-xl border border-line p-3">
                    <p class="text-sm" x-text="part.type === 'standard' ? 'Questionário padrão institucional' : 'Questionário complementar'"></p>
                    <h3 class="wrap-anywhere font-semibold" x-text="part.title_snapshot"></h3>
                    <p class="mt-1 text-sm tabular-nums" x-show="part.type === 'complementary'"
                        x-text="part.average_score === null ? 'Sem perguntas respondidas' : 'Média complementar ' + formatScore(part.average_score)"></p>
                    <ol class="mt-2 grid gap-2">
                        <template x-for="answer in part.answers" :key="answer.id">
                            <li class="ui-card flex items-start justify-between gap-3 p-3"><span class="break-words" x-text="answer.question_text_snapshot"></span><strong class="tabular-nums" x-text="answer.score"></strong></li>
                        </template>
                    </ol>
                </section>
            </template>
            <p class="mt-4 whitespace-pre-wrap break-words" x-show="selected?.notes" x-text="selected?.notes"></p>
        </div>
    </x-ui.dialog>
</div>

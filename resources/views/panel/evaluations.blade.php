<div x-data="evaluationModule(@js($config))">
    <x-ui.alert variant="success" class="mb-4" x-show="message" x-text="message"  x-cloak></x-ui.alert>
    <x-ui.alert variant="error" class="mb-4" x-show="problem" x-text="problem"  x-cloak></x-ui.alert>
    <x-ui.card>
        <x-ui.loading x-show="loadingCycles || loading">Carregando avaliações…</x-ui.loading>
        <div x-show="!loadingCycles && !cycles.length && !problem" x-cloak>
            <x-ui.empty title="Nenhum ciclo aberto" icon="calendar">Você poderá avaliar quando um ciclo for aberto.</x-ui.empty>
        </div>
        <div x-show="cycles.length" x-cloak>
            <div class="panel-tools">
                <div class="panel-field w-full max-w-md">
                    <label class="ui-label" for="evaluation-cycle">Ciclo aberto</label>
                    <x-ui.select id="evaluation-cycle"  x-model="cycleId" @change="load()" ::disabled="loading">
                        <template x-for="cycle in cycles" :key="cycle.id"><option :value="String(cycle.id)" x-text="cycle.name"></option></template>
                    </x-ui.select>
                </div>
            </div>
            <div x-show="!loading && !rows.length && !problem" x-cloak>
                <x-ui.empty title="Nenhum funcionário disponível" icon="users">Os funcionários ativos que você pode avaliar aparecem aqui.</x-ui.empty>
            </div>
            <div class="ui-table-wrap" x-show="!loading && rows.length" x-cloak>
                <x-ui.table>
                    <caption class="sr-only">Funcionários para avaliar</caption>
                    <thead><tr><th scope="col">Funcionário</th><th scope="col">Cargo</th><th scope="col">Setor</th><th scope="col">Situação</th><th scope="col" class="text-right">Ações</th></tr></thead>
                    <tbody>
                        <template x-for="row in rows" :key="row.id">
                            <tr>
                                <td data-label="Funcionário" class="font-semibold" x-text="row.name"></td>
                                <td data-label="Cargo" x-text="row.job_title?.name ?? '—'"></td>
                                <td data-label="Setor" x-text="row.department?.name ?? '—'"></td>
                                <td data-label="Situação"><x-ui.badge ::class="row.evaluated ? 'ui-badge-highlight' : 'ui-badge-warning'" x-text="row.evaluated ? 'Avaliado' : 'Pendente'"></x-ui.badge></td>
                                <td data-label="Ações"><div class="panel-row-actions"><x-ui.button variant="primary" @click="begin(row)" ::disabled="row.evaluated">Avaliar</x-ui.button></div></td>
                            </tr>
                        </template>
                    </tbody>
                </x-ui.table>
            </div>
            <x-ui.pagination />
        </div>
    </x-ui.card>
    <x-ui.dialog title="Registrar avaliação" heading-id="evaluation-dialog-title">
        <p class="mt-2 font-semibold text-slate-900" x-text="employee?.name ?? ''"></p>
        <x-ui.loading x-show="loadingQuestionnaire">Carregando questionário…</x-ui.loading>
        <x-ui.alert variant="error" class="mt-4" x-show="dialogProblem" x-text="dialogProblem"></x-ui.alert>
        <template x-if="template?.questions?.length">
            <form class="mt-4 grid gap-4" @submit.prevent="submit()">
                <p class="text-sm" x-text="template.title"></p>
                <template x-for="entry in template.questions" :key="entry.id">
                    <div class="ui-card grid gap-2 p-4">
                        <label class="ui-label break-words" :for="'score-' + entry.id" x-text="entry.question_text"></label>
                        <p class="text-sm break-words" x-show="entry.helper_text" :id="'hint-' + entry.id" x-text="entry.helper_text"></p>
                        <x-ui.select class="max-w-44 tabular-nums" ::id="'score-' + entry.id" ::aria-describedby="entry.helper_text ? 'hint-' + entry.id : null" x-model.number="scores[entry.id]" required>
                            <option value="">Selecione a nota</option>
                            <template x-for="value in 11" :key="value"><option :value="value - 1" x-text="value - 1"></option></template>
                        </x-ui.select>
                    </div>
                </template>
                <div>
                    <label class="ui-label" for="evaluation-notes">Observações (opcional)</label>
                    <textarea id="evaluation-notes" class="ui-input" x-model="notes" rows="4"></textarea>
                </div>
                <div class="ui-card flex flex-wrap items-center justify-between gap-3 p-4" aria-live="polite">
                    <div><p class="ui-label">Prévia da média</p><strong class="font-display text-2xl tabular-nums" x-text="formatScore(average)"></strong></div>
                    <x-ui.badge ::class="'ui-badge-' + band.key" x-text="band.label"></x-ui.badge>
                </div>
                <x-ui.button variant="primary" type="submit" class="justify-self-start" ::disabled="busy || !complete">Enviar avaliação</x-ui.button>
            </form>
        </template>
    </x-ui.dialog>
</div>

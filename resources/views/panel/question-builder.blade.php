<form x-show="mode === 'duplicate'" @submit.prevent="duplicate()" class="mt-4 grid gap-4">
    <p>As perguntas e a ordem serão mantidas no novo questionário.</p>
    <div>
        <label class="ui-label" for="duplicate-job">Cargo de destino</label>
        <select id="duplicate-job" class="ui-input" x-model="values.job_title_id">
            <option value="">Sem cargo</option>
            <template x-for="job in lookup.jobs" :key="job.id"><option :value="String(job.id)" x-text="job.name"></option></template>
        </select>
    </div>
    <div>
        <label class="ui-label" for="duplicate-sector">Setor de destino</label>
        <select id="duplicate-sector" class="ui-input" x-model="values.department_id">
            <option value="">Sem setor</option>
            <template x-for="department in lookup.departments" :key="department.id"><option :value="String(department.id)" x-text="department.name"></option></template>
        </select>
    </div>
    <p class="text-sm font-semibold" x-text="scopeLabel(values)"></p>
    <label class="flex min-h-11 items-center gap-2">
        <input type="checkbox" class="size-5 accent-brand" x-model="values.is_active">
        Ativar a cópia
    </label>
    <x-ui.button variant="primary" type="submit" class="justify-self-start" ::disabled="busy">Duplicar questionário</x-ui.button>
</form>
<div x-show="mode === 'questions'" class="mt-4 grid gap-4">
    <p class="text-sm">Cada pergunta ativa recebe uma nota de 0 a 10. Desative uma pergunta para removê-la de novas avaliações e preservar o histórico.</p>
    <x-ui.button variant="secondary" class="justify-self-start" @click="chooseQuestion()"><x-ui.icon name="plus" /> Adicionar pergunta</x-ui.button>
    <p x-show="questions.length === 0" class="text-sm">Nenhuma pergunta cadastrada.</p>
    <ol class="grid gap-2">
        <template x-for="(entry, index) in questions" :key="entry.id">
            <li class="ui-card p-3">
                <div class="flex items-start gap-2"><span class="ui-badge ui-badge-neutral tabular-nums" x-text="entry.sort_order"></span><span class="min-w-0 flex-1 break-words font-semibold text-slate-900" x-text="entry.question_text"></span></div>
                <div class="panel-options mt-2">
                    <x-ui.button variant="ghost" @click="chooseQuestion(entry)">Editar</x-ui.button>
                    <x-ui.button variant="secondary" @click="moveQuestion(index, -1)" ::disabled="busy || index === 0" ::aria-label="'Subir pergunta ' + entry.sort_order">↑</x-ui.button>
                    <x-ui.button variant="secondary" @click="moveQuestion(index, 1)" ::disabled="busy || index === questions.length - 1" ::aria-label="'Descer pergunta ' + entry.sort_order">↓</x-ui.button>
                    <x-ui.button variant="secondary" @click="toggleQuestion(entry)" ::disabled="busy" x-text="entry.is_active ? 'Remover das avaliações' : 'Reativar'"></x-ui.button>
                </div>
            </li>
        </template>
    </ol>
    <template x-if="question">
        <form class="grid gap-3 rounded-xl border border-teal-200 bg-brand-soft p-4" @submit.prevent="saveQuestion()">
            <label class="ui-label" for="question-text">Enunciado</label>
            <textarea id="question-text" class="ui-input" x-model="question.question_text" rows="3" required></textarea>
            <label class="ui-label" for="question-helper">Orientação (opcional)</label>
            <input id="question-helper" class="ui-input" x-model="question.helper_text" maxlength="255">
            <label class="ui-label" for="question-order">Ordem</label>
            <input id="question-order" class="ui-input" x-model.number="question.sort_order" type="number" min="1" max="65535" required>
            <div class="panel-options"><x-ui.button variant="primary" type="submit" ::disabled="busy">Salvar pergunta</x-ui.button><x-ui.button variant="secondary" @click="question = null">Cancelar</x-ui.button></div>
        </form>
    </template>
</div>

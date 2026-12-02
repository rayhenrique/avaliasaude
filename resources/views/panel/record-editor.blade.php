<form class="mt-4 grid gap-4" x-show="mode === 'edit'" @submit.prevent="saveRecord()">
    @if ($section === 'questionarios')
        <p class="text-sm">Deixe setor e cargo em branco para o padrão institucional. Modelos ativos ficam bloqueados enquanto houver ciclo aberto.</p>
        <p class="text-sm font-semibold" x-text="scopeLabel(values)" aria-live="polite"></p>
    @endif
    <template x-for="entry in editorFields" :key="entry.name">
        <div class="panel-field">
            <label class="ui-label" :for="'field-' + entry.name" x-text="entry.label"></label>
            <template x-if="entry.type === 'textarea'">
                <textarea class="ui-input" :id="'field-' + entry.name" :name="entry.name" x-model="values[entry.name]" :required="entry.required" rows="4"
                    :aria-invalid="Boolean(fieldError(entry.name))" :aria-describedby="'error-' + entry.name"></textarea>
            </template>
            <template x-if="entry.type === 'select'">
                <x-ui.select ::id="'field-' + entry.name" ::name="entry.name" x-model="values[entry.name]" ::required="entry.required"
                    ::disabled="busy || (entry.name === 'department_id' && config.coordinator && selected && config.kind === 'funcionarios')"
                    ::aria-invalid="Boolean(fieldError(entry.name))" ::aria-describedby="'error-' + entry.name">
                    <option value="" x-text="entry.required ? 'Selecione' : (entry.lookup === 'jobs' ? 'Sem cargo' : 'Sem setor')"></option>
                    <template x-for="option in lookup[entry.lookup]" :key="option.id"><option :value="String(option.id)" x-text="option.name"></option></template>
                </x-ui.select>
            </template>
            <template x-if="entry.type === 'checkbox'">
                <div class="flex min-h-11 items-center gap-2">
                    <input class="size-5 accent-brand" type="checkbox" :id="'field-' + entry.name" :name="entry.name" x-model="values[entry.name]">
                    <label class="inline-flex min-h-11 items-center" :for="'field-' + entry.name" x-text="values[entry.name] ? 'Sim' : 'Não'"></label>
                </div>
            </template>
            <template x-if="entry.type === 'cpf'">
                <x-ui.input class="tabular-nums" id="field-cpf" name="cpf" ::value="values.cpf" @input="maskInput($event)"
                    placeholder="000.000.000-00" inputmode="numeric" maxlength="14" autocomplete="off" required
                    ::aria-invalid="Boolean(fieldError('cpf'))" aria-describedby="error-cpf" />
            </template>
            <template x-if="!['textarea', 'select', 'checkbox', 'cpf'].includes(entry.type)">
                <x-ui.input ::id="'field-' + entry.name" ::name="entry.name" ::type="entry.type" ::required="entry.required" ::maxlength="entry.max"
                    ::min="entry.type === 'number' ? 1 : null" ::max="entry.type === 'number' ? 65535 : null"
                    ::aria-invalid="Boolean(fieldError(entry.name))" ::aria-describedby="'error-' + entry.name" x-model="values[entry.name]" />
            </template>
            <p class="mt-1 text-sm text-critical" :id="'error-' + entry.name" x-show="fieldError(entry.name)" x-text="fieldError(entry.name)"></p>
        </div>
    </template>
    @if ($section === 'funcionarios')
        <p class="text-sm" x-show="!busy && (!lookup.departments.length || !lookup.jobs.length)">É necessário ter pelo menos um setor e um cargo cadastrados manualmente.</p>
    @endif
    <div class="panel-options">
        <x-ui.button variant="primary" type="submit" ::disabled="busy || (config.kind === 'funcionarios' && (!lookup.departments.length || !lookup.jobs.length))" x-text="busy ? 'Aguarde…' : 'Salvar'">Salvar</x-ui.button>
        <x-ui.button variant="secondary" @click="$refs.dialog.close()">Cancelar</x-ui.button>
    </div>
</form>

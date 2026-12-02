<div x-data="userModule(@js($config))">
    <x-ui.card class="space-y-4 p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-extrabold" x-ref="listHeading" tabindex="-1">Contas de acesso</h2>
            <x-ui.button @click="edit()">Cadastrar usuário</x-ui.button>
        </div>

        <form class="grid items-end gap-3 min-[360px]:grid-cols-2 xl:grid-cols-3" @submit.prevent="applyFilters()">
            <label class="min-w-0 min-[360px]:col-span-2 xl:col-span-1">
                <span class="ui-label">Nome ou e-mail</span>
                <x-ui.input type="search" maxlength="150" x-model="filters.search" />
            </label>
            <label class="min-w-0">
                <span class="ui-label">Perfil</span>
                <x-ui.select class="text-sm" x-model="filters.role">
                    <option value="">Todos</option>
                    <template x-for="(label, value) in roles" :key="value"><option :value="value" x-text="label"></option></template>
                </x-ui.select>
            </label>
            <label class="min-w-0">
                <span class="ui-label">Setor</span>
                <x-ui.select class="text-sm" x-model="filters.department_id">
                    <option value="">Todos</option>
                    <template x-for="sector in departments" :key="sector.id"><option :value="sector.id" x-text="sector.name"></option></template>
                </x-ui.select>
            </label>
            <label class="min-w-0">
                <span class="ui-label">Status da conta</span>
                <x-ui.select class="text-sm" x-model="filters.status">
                    <option value="">Todos</option>
                    <option value="active">Ativo</option>
                    <option value="inactive">Inativo</option>
                </x-ui.select>
            </label>
            <label class="min-w-0">
                <span class="ui-label">Aprovação</span>
                <x-ui.select class="text-sm" x-model="filters.approval">
                    <option value="">Todas</option>
                    <template x-for="(label, value) in approvals" :key="value"><option :value="value" x-text="label"></option></template>
                </x-ui.select>
            </label>
            <div class="flex flex-wrap gap-2 min-[360px]:col-span-2 xl:col-span-1">
                <x-ui.button type="submit">Filtrar</x-ui.button>
                <x-ui.button variant="secondary" @click="clearFilters()">Limpar filtros</x-ui.button>
            </div>
        </form>

        <div class="flex flex-wrap items-center gap-2" x-show="optionsProblem" x-cloak>
            <p role="alert" x-text="optionsProblem"></p>
            <x-ui.button variant="secondary" @click="loadDepartments()">Carregar setores novamente</x-ui.button>
        </div>
        <p class="ui-alert ui-alert-success" role="status" x-show="message" x-text="message" x-cloak></p>
        <p class="ui-alert ui-alert-error" role="alert" x-show="problem" x-text="problem" x-cloak></p>
        <x-ui.loading x-show="loading" x-cloak>Carregando usuários...</x-ui.loading>
        <x-ui.empty title="Nenhum usuário encontrado" icon="users" x-show="!loading && !problem && !rows.length" x-cloak />

        <div class="ui-table-wrap" x-show="!loading && rows.length" x-cloak>
        <x-ui.table role="table">
            <caption class="sr-only">Usuários cadastrados</caption>
            <thead>
                <tr>
                    <th scope="col">Usuário</th>
                    <th scope="col">Perfil</th>
                    <th scope="col">Setores</th>
                    <th scope="col">Status da conta</th>
                    <th scope="col">Aprovação</th>
                    <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                <template x-for="row in rows" :key="row.id">
                    <tr>
                        <th scope="row" class="text-left">
                            <span class="block font-semibold" x-text="row.name"></span>
                            <span class="block max-w-80 wrap-anywhere text-sm font-normal text-slate-600" x-text="row.email"></span>
                        </th>
                        <td data-label="Perfil" x-text="roles[row.role]"></td>
                        <td data-label="Setores">
                            <div>
                                <span x-show="!userSectors(row).length">—</span>
                                <ul class="space-y-1" x-show="userSectors(row).length">
                                    <template x-for="sector in userSectors(row)" :key="sector.id">
                                        <li class="flex flex-wrap items-center gap-1.5">
                                            <span x-text="sector.label"></span>
                                            <span class="ui-badge ui-badge-good" x-show="sector.primary">Principal</span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </td>
                        <td data-label="Status da conta"><span class="ui-badge" :class="row.is_active ? 'ui-badge-highlight' : 'ui-badge-neutral'" x-text="row.is_active ? 'Ativo' : 'Inativo'"></span></td>
                        <td data-label="Aprovação"><span class="ui-badge" :class="{pending: 'ui-badge-warning', approved: 'ui-badge-highlight', rejected: 'ui-badge-critical'}[row.approval_status]" x-text="approvals[row.approval_status]"></span></td>
                        <td data-label="Ações"><x-ui.button variant="secondary" @click="details(row)" x-bind:aria-label="'Ver dados de ' + row.name">Ver dados</x-ui.button></td>
                    </tr>
                </template>
            </tbody>
        </x-ui.table>
        </div>
        <x-ui.pagination />
    </x-ui.card>

    <x-ui.dialog title="Usuário" heading-id="user-dialog-title" dynamic-title
        @close="clearDialog()" @cancel="if (busy) $event.preventDefault()" @submit="if (busy) $event.preventDefault()">
        <p class="ui-alert ui-alert-error" role="alert" x-show="dialogProblem" x-text="dialogProblem" x-cloak></p>

        <template x-if="mode === 'detail' && selected">
            <div class="space-y-4">
                <dl class="grid gap-3 break-words sm:grid-cols-2">
                    <div><dt class="font-semibold">Nome</dt><dd x-text="selected.name"></dd></div>
                    <div><dt class="font-semibold">E-mail</dt><dd class="break-all" x-text="selected.email"></dd></div>
                    <div><dt class="font-semibold">Perfil</dt><dd x-text="roles[selected.role]"></dd></div>
                    <div><dt class="font-semibold" x-text="selected.role === 'coordenador' ? 'Setor principal' : 'Setor'"></dt><dd x-text="selected.department?.name ?? '—'"></dd></div>
                    <div class="sm:col-span-2" x-show="selected.role === 'coordenador'">
                        <dt class="font-semibold">Demais setores vinculados</dt>
                        <dd>
                            <ul class="list-inside list-disc" x-show="(selected.coordinator_departments ?? []).some(sector => sector.id !== selected.department_id)">
                                <template x-for="sector in (selected.coordinator_departments ?? []).filter(sector => sector.id !== selected.department_id)" :key="sector.id">
                                    <li x-text="sector.name + (sector.is_available ? '' : ' (indisponível)')"></li>
                                </template>
                            </ul>
                            <span x-show="!(selected.coordinator_departments ?? []).some(sector => sector.id !== selected.department_id)">Nenhum</span>
                        </dd>
                    </div>
                    <div><dt class="font-semibold">Status da conta</dt><dd x-text="selected.is_active ? 'Ativo' : 'Inativo'"></dd></div>
                    <div><dt class="font-semibold">Aprovação</dt><dd x-text="approvals[selected.approval_status]"></dd></div>
                    <div><dt class="font-semibold">Data do cadastro</dt><dd class="tabular-nums" x-text="formatDate(selected.created_at)"></dd></div>
                    <div x-show="selected.approved_at"><dt class="font-semibold">Data da decisão</dt><dd class="tabular-nums" x-text="formatDate(selected.approved_at)"></dd></div>
                    <div class="sm:col-span-2" x-show="selected.rejection_reason"><dt class="font-semibold">Motivo da rejeição</dt><dd x-text="selected.rejection_reason"></dd></div>
                </dl>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button @click="edit(selected)">Editar</x-ui.button>
                    <x-ui.button variant="secondary" @click="confirm('password')">Redefinir senha</x-ui.button>
                    <x-ui.button variant="secondary" x-show="!selected.is_active" @click="confirm('activate')">Ativar</x-ui.button>
                    <x-ui.button variant="secondary" x-show="selected.is_active && !ownAccount" @click="confirm('deactivate')">Inativar</x-ui.button>
                    <x-ui.button variant="secondary" x-show="pendingCoordinator" @click="confirm('approve')">Aprovar</x-ui.button>
                    <x-ui.button variant="secondary" x-show="pendingCoordinator" @click="confirm('reject')">Rejeitar</x-ui.button>
                </div>
            </div>
        </template>

        <template x-if="mode === 'edit'">
            <form class="space-y-4" @submit.prevent="save()">
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="min-w-0">
                        <span class="ui-label">Nome completo</span>
                        <x-ui.input autocomplete="off" maxlength="150" x-model="values.name" aria-describedby="user-name-error" x-bind:aria-invalid="Boolean(fieldError('name'))" required />
                        <span id="user-name-error" class="text-red-700" x-text="fieldError('name')"></span>
                    </label>
                    <label class="min-w-0">
                        <span class="ui-label">E-mail</span>
                        <x-ui.input type="email" autocomplete="off" maxlength="150" x-model="values.email" aria-describedby="user-email-error" x-bind:aria-invalid="Boolean(fieldError('email'))" required />
                        <span id="user-email-error" class="text-red-700" x-text="fieldError('email')"></span>
                    </label>
                    <label class="min-w-0">
                        <span class="ui-label">Perfil</span>
                        <x-ui.select x-model="values.role" @change="$nextTick(() => changeRole())" x-bind:disabled="ownAccount" aria-describedby="user-role-error" x-bind:aria-invalid="Boolean(fieldError('role'))" required>
                            <option value="">Selecione um perfil</option>
                            <template x-for="(label, value) in roles" :key="value"><option :value="value" x-text="label"></option></template>
                        </x-ui.select>
                        <span id="user-role-error" class="text-red-700" x-text="fieldError('role')"></span>
                    </label>
                    <label class="min-w-0" x-show="values.role !== 'coordenador'">
                        <span class="ui-label">Setor opcional</span>
                        <x-ui.select x-model="values.department_id"
                            aria-describedby="user-optional-sector-error" x-bind:aria-invalid="Boolean(fieldError('department_id'))">
                            <option value="">Selecione um setor</option>
                            <template x-if="selected?.department_id && !departments.some(sector => sector.is_active && sector.id === selected.department_id)">
                                <option :value="selected.department_id" x-text="(selected.department?.name ?? 'Setor atual') + ' (vínculo atual)'"></option>
                            </template>
                            <template x-for="sector in departments.filter(sector => sector.is_active)" :key="sector.id">
                                <option :value="sector.id" x-text="sector.name"></option>
                            </template>
                        </x-ui.select>
                        <span id="user-optional-sector-error" class="text-red-700" x-text="fieldError('department_id')"></span>
                    </label>
                    <template x-if="values.role === 'coordenador'">
                        <fieldset class="min-w-0 space-y-2 rounded-xl border border-line p-3 sm:col-span-2" aria-describedby="coordinator-sectors-help coordinator-sectors-error">
                            <legend class="ui-label px-1">Setores vinculados</legend>
                            <p id="coordinator-sectors-help" class="text-sm">Marque os setores aos quais o coordenador terá acesso.</p>
                            <p class="text-sm" x-show="!departmentChoices.length">Nenhum setor ativo está disponível.</p>
                            <div class="grid max-h-52 gap-x-3 overflow-y-auto sm:grid-cols-2">
                                <template x-for="sector in departmentChoices" :key="sector.id">
                                    <label class="flex min-h-11 items-center gap-2 text-sm">
                                        <input class="size-5 shrink-0 accent-brand" type="checkbox" :checked="values.department_ids.includes(sector.id)"
                                            :disabled="!sector.is_available && !values.department_ids.includes(sector.id)"
                                            @change="toggleDepartment(sector, $event.target.checked)">
                                        <span x-text="sector.name + (sector.is_available ? '' : ' (indisponível)')"></span>
                                    </label>
                                </template>
                            </div>
                            <p id="coordinator-sectors-error" class="text-sm text-critical" x-text="fieldError('department_ids')"></p>
                            <label class="block min-w-0">
                                <span class="ui-label">Setor principal</span>
                                <x-ui.select x-model="values.department_id" aria-describedby="coordinator-primary-error"
                                    x-bind:aria-invalid="Boolean(fieldError('department_id'))" required>
                                    <option value="">Selecione um dos setores vinculados</option>
                                    <template x-for="sector in primaryChoices" :key="sector.id">
                                        <option :value="sector.id" x-text="sector.name + (sector.is_available ? '' : ' (indisponível)')"></option>
                                    </template>
                                </x-ui.select>
                                <span id="coordinator-primary-error" class="text-sm text-critical" x-text="fieldError('department_id')"></span>
                            </label>
                        </fieldset>
                    </template>
                    <template x-if="!selected">
                        <div class="grid gap-3 sm:col-span-2 sm:grid-cols-2">
                            @include('panel.user-password-fields')
                        </div>
                    </template>
                </div>
                <x-ui.button type="submit" x-bind:disabled="busy">Salvar</x-ui.button>
            </form>
        </template>

        <template x-if="mode === 'links' && selected">
            <div class="space-y-4">
                <p class="break-words font-semibold" x-text="selected.name"></p>
                <template x-if="values.role === 'coordenador'">
                    <div>
                        <p class="font-semibold">Setores após salvar</p>
                        <ul class="list-inside list-disc">
                            <template x-for="sector in linkedChoices" :key="sector.id">
                                <li x-text="sector.name + (String(sector.id) === values.department_id ? ' (principal)' : '')"></li>
                            </template>
                        </ul>
                    </div>
                </template>
                <p x-show="values.role !== 'coordenador'">A alteração de perfil remove os vínculos de coordenador.</p>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button @click="save(true)" x-bind:disabled="busy">Confirmar alterações</x-ui.button>
                    <x-ui.button variant="secondary" @click="mode = 'edit'" x-bind:disabled="busy">Voltar à edição</x-ui.button>
                </div>
            </div>
        </template>

        <template x-if="selected && mode && !['detail', 'edit', 'links'].includes(mode)">
            <form class="space-y-4" @submit.prevent="runAction()">
                <p class="break-words font-semibold" x-text="selected.name"></p>
                <p x-text="actionDescription"></p>
                <label class="block" x-show="mode === 'reject'">
                    <span class="ui-label">Motivo da rejeição (opcional)</span>
                    <textarea class="ui-input min-h-24" maxlength="255" x-model="values.rejection_reason"
                        aria-describedby="user-rejection-error" x-bind:aria-invalid="Boolean(fieldError('rejection_reason'))"></textarea>
                    <span id="user-rejection-error" class="text-red-700" x-text="fieldError('rejection_reason')"></span>
                </label>
                <template x-if="mode === 'password'">
                    <div class="grid gap-3 sm:grid-cols-2">
                        @include('panel.user-password-fields')
                    </div>
                </template>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" x-bind:disabled="busy">Confirmar</x-ui.button>
                    <x-ui.button variant="secondary" @click="open('detail', selected)" x-bind:disabled="busy">Voltar aos dados</x-ui.button>
                </div>
            </form>
        </template>
    </x-ui.dialog>
</div>

import { allPages, api, endpoint, queryUrl } from './http.js';
import { collectionState } from './panel-records.js';

const roles = {
    superadmin: 'Superadmin',
    secretario: 'Secretário',
    subsecretario: 'Subsecretário',
    rh: 'RH',
    coordenador: 'Coordenador',
};
const approvals = { pending: 'Pendente', approved: 'Aprovado', rejected: 'Rejeitado' };
const actions = {
    activate: ['Ativar conta', 'A conta volta a ficar disponível, conforme a situação da aprovação.', 'Conta ativada.'],
    deactivate: ['Inativar conta', 'A conta perde o acesso ao painel. O histórico de avaliações é preservado.', 'Conta inativada.'],
    approve: ['Aprovar cadastro', 'O coordenador poderá acessar o painel enquanto a conta estiver ativa.', 'Cadastro aprovado.'],
    reject: ['Rejeitar cadastro', 'O coordenador continuará sem acesso ao painel.', 'Cadastro rejeitado.'],
    password: ['Redefinir senha', 'Informe a nova senha para esta conta.', 'Senha redefinida.'],
};
const emptyFilters = () => ({ search: '', role: '', department_id: '', status: '', approval: '' });

export function userModule(config) {
    return {
        ...collectionState(),
        roles, approvals, filters: emptyFilters(), appliedFilters: emptyFilters(), departments: [],
        mode: '', selected: null, values: {}, dialogProblem: '', optionsProblem: '',
        get ownAccount() { return this.selected?.id === config.actorId; },
        get pendingCoordinator() {
            return this.selected?.role === 'coordenador' && this.selected.approval_status === 'pending';
        },
        get dialogTitle() {
            if (this.mode === 'detail') return 'Dados do usuário';
            if (this.mode === 'edit') return this.selected ? 'Editar usuário' : 'Cadastrar usuário';
            if (this.mode === 'links') return 'Confirmar vínculos de setor';
            return actions[this.mode]?.[0] ?? '';
        },
        get actionDescription() { return actions[this.mode]?.[1] ?? ''; },
        get departmentChoices() {
            const assigned = this.selected?.coordinator_departments ?? [];
            const available = this.departments.filter((sector) => sector.is_active)
                .map((sector) => ({ ...sector, is_available: true }));
            return [...new Map([...assigned, ...available].map((sector) => [sector.id, sector])).values()]
                .sort((first, second) => first.name.localeCompare(second.name, 'pt-BR'));
        },
        get primaryChoices() {
            return this.departmentChoices.filter((sector) => this.values.department_ids?.includes(sector.id)
                && (sector.is_available || this.values.department_id === String(sector.id)));
        },
        get linkedChoices() {
            return this.departmentChoices.filter((sector) => this.values.department_ids?.includes(sector.id));
        },
        userSectors(row) {
            if (row?.role === 'coordenador') {
                const linked = row.coordinator_departments ?? [];
                if (linked.length) {
                    return linked.map((sector) => ({
                        id: sector.id,
                        label: sector.name + (sector.is_available ? '' : ' (indisponível)'),
                        primary: linked.length > 1 && sector.id === row.department_id,
                    }));
                }
            }
            return row?.department ? [{ id: row.department.id, label: row.department.name, primary: false }] : [];
        },
        init() {
            this.load();
            this.loadDepartments();
        },
        async loadDepartments() {
            this.optionsProblem = '';
            try {
                this.departments = await allPages(config.departments);
            } catch (error) {
                this.optionsProblem = error.message;
            }
        },
        load(page = 1) {
            return this.requestRows(queryUrl(config.list, { ...this.appliedFilters, page }));
        },
        applyFilters() {
            this.appliedFilters = { ...this.filters };
            this.load();
        },
        clearFilters() {
            this.filters = emptyFilters();
            this.applyFilters();
        },
        open(mode, row, values = {}) {
            this.mode = mode;
            this.selected = row;
            this.values = values;
            this.dialogProblem = '';
            this.fieldErrors = {};
            if (!this.$refs.dialog.open) this.$refs.dialog.showModal();
            this.$nextTick(() => this.$refs.dialog.querySelector('header button').focus());
        },
        clearDialog() {
            this.mode = '';
            this.selected = null;
            this.values = {};
        },
        async details(row) {
            this.open('detail', row);
            try {
                const current = await api(endpoint(config.item, row.id));
                if (this.mode === 'detail' && this.selected?.id === row.id) this.selected = current;
            } catch (error) {
                if (this.mode === 'detail' && this.selected?.id === row.id) this.dialogProblem = error.message;
            }
        },
        edit(row = null) {
            this.open('edit', row, {
                name: row?.name ?? '',
                email: row?.email ?? '',
                role: row?.role ?? '',
                department_id: String(row?.department_id ?? ''),
                department_ids: (row?.coordinator_departments ?? []).map((sector) => sector.id),
                password: '',
                password_confirmation: '',
            });
        },
        toggleDepartment(sector, checked) {
            if (checked && sector.is_available) {
                this.values.department_ids = [...new Set([...this.values.department_ids, sector.id])];
                if (this.values.department_ids.length === 1) this.values.department_id = String(sector.id);
            } else {
                this.values.department_ids = this.values.department_ids.filter((id) => id !== sector.id);
                if (this.values.department_id === String(sector.id)) this.values.department_id = '';
            }
        },
        changeRole() {
            if (this.values.role !== 'coordenador') return;
            if (this.values.department_ids.includes(Number(this.values.department_id))) return;
            const sector = this.departmentChoices.find((option) => option.id === Number(this.values.department_id) && option.is_available);
            this.values.department_id = '';
            if (sector && !this.values.department_ids.length) this.toggleDepartment(sector, true);
        },
        save(confirmed = false) {
            const { name, email, role, department_id, department_ids, password, password_confirmation } = this.values;
            const row = this.selected;
            const body = { name, email, role };
            const coordinator = role === 'coordenador';
            const wasCoordinator = row?.role === 'coordenador';
            const primaryChanged = department_id !== String(row?.department_id ?? '');
            const original = (row?.coordinator_departments ?? []).map((sector) => sector.id);
            const linksChanged = coordinator && (department_ids.length !== original.length
                || department_ids.some((id) => !original.includes(id)));

            if (coordinator && !department_ids.includes(Number(department_id))) {
                this.dialogProblem = 'Vincule pelo menos um setor ativo e selecione o setor principal.';
                return;
            }
            if (!row || primaryChanged || (coordinator && !wasCoordinator)) {
                body.department_id = department_id || null;
            }
            if (coordinator && (!row || linksChanged || !wasCoordinator)) body.department_ids = department_ids;
            if (!row) Object.assign(body, { password, password_confirmation });

            if (!confirmed && row && (linksChanged || coordinator !== wasCoordinator || (coordinator && primaryChanged))) {
                this.mode = 'links';
                this.dialogProblem = '';
                this.$nextTick(() => this.$refs.dialog.querySelector('header button').focus());
                return;
            }
            return this.submit(row ? endpoint(config.item, row.id) : config.list, row ? 'PATCH' : 'POST', body,
                row ? 'Alterações salvas.' : 'Usuário cadastrado.');
        },
        confirm(mode) {
            this.open(mode, this.selected, { rejection_reason: '', password: '', password_confirmation: '' });
        },
        runAction() {
            const { rejection_reason, password, password_confirmation } = this.values;
            const body = {
                reject: { rejection_reason },
                password: { password, password_confirmation },
            }[this.mode];

            return this.submit(endpoint(config.actions[this.mode], this.selected.id), 'POST', body, actions[this.mode][2]);
        },
        async submit(path, method, body, message) {
            if (this.busy) return;
            this.busy = true;
            this.message = '';
            this.dialogProblem = '';
            this.fieldErrors = {};
            try {
                await api(path, method, body);
                this.$refs.dialog.close();
                this.message = message;
                await this.load(this.pagination.current_page);
                this.$refs.listHeading.focus();
            } catch (error) {
                if (this.mode === 'links') this.mode = 'edit';
                this.dialogProblem = error.message;
                this.fieldErrors = error.fields ?? {};
            } finally {
                this.busy = false;
            }
        },
    };
}

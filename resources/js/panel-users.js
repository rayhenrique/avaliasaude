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
            return actions[this.mode]?.[0] ?? '';
        },
        get actionDescription() { return actions[this.mode]?.[1] ?? ''; },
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
                password: '',
                password_confirmation: '',
            });
        },
        save() {
            const { name, email, role, department_id, password, password_confirmation } = this.values;
            const row = this.selected;
            const body = { name, email, role };
            const becomesCoordinator = role === 'coordenador' && role !== row?.role;
            if (!row || department_id !== String(row.department_id ?? '') || becomesCoordinator) {
                body.department_id = department_id || null;
            }
            if (!row) Object.assign(body, { password, password_confirmation });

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
                this.dialogProblem = error.message;
                this.fieldErrors = error.fields ?? {};
            } finally {
                this.busy = false;
            }
        },
    };
}

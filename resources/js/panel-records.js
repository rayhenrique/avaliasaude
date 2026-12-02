import { allPages, api, endpoint, formatDate, maskCpf, queryUrl } from './http.js';

const column = (key, label) => ({ key, label });
const field = (name, label, type = 'text', required = true, lookup = null, max = null) => ({
    name, label, type, required, lookup, max,
});
const enabled = field('is_active', 'Ativo', 'checkbox', false);

const schemas = {
    aprovacoes: { columns: [column('name', 'Nome'), column('email', 'E-mail'), column('department.name', 'Setor'), column('created_at', 'Solicitado em')] },
    setores: {
        singular: 'setor', search: true,
        columns: [column('name', 'Setor'), column('code', 'Sigla'), column('is_active', 'Status')],
        fields: [field('name', 'Nome do setor', 'text', true, null, 120), field('code', 'Sigla', 'text', false, null, 30), enabled],
    },
    cargos: {
        singular: 'cargo', search: true,
        columns: [column('name', 'Cargo'), column('description', 'Descrição'), column('is_active', 'Status')],
        fields: [field('name', 'Nome do cargo', 'text', true, null, 120), field('description', 'Descrição', 'textarea', false), enabled],
    },
    funcionarios: {
        singular: 'funcionário', search: true,
        columns: [column('name', 'Nome'), column('formatted_cpf', 'CPF'), column('department.name', 'Setor'), column('job_title.name', 'Cargo'), column('is_active', 'Status')],
        fields: [
            field('name', 'Nome completo', 'text', true, null, 150), field('cpf', 'CPF', 'cpf', true, null, 14),
            field('department_id', 'Setor', 'select', true, 'departments'), field('job_title_id', 'Cargo', 'select', true, 'jobs'),
            field('registration_number', 'Matrícula', 'text', false, null, 50), enabled,
        ],
    },
    questionarios: {
        singular: 'questionário',
        columns: [column('title', 'Título'), column('scope', 'Escopo'), column('job_title.name', 'Cargo'), column('department.name', 'Setor'), column('questions_count', 'Perguntas'), column('is_active', 'Status')],
        fields: [
            field('title', 'Título', 'text', true, null, 160), field('job_title_id', 'Cargo (opcional)', 'select', false, 'jobs'),
            field('department_id', 'Setor (opcional)', 'select', false, 'departments'), enabled,
        ],
    },
    ciclos: {
        singular: 'ciclo',
        columns: [column('name', 'Ciclo'), column('starts_at', 'Data inicial'), column('ends_at', 'Data final'), column('status', 'Status')],
        fields: [field('name', 'Nome do ciclo', 'text', true, null, 120), field('starts_at', 'Data inicial', 'date'), field('ends_at', 'Data final', 'date')],
    },
    ajuda: {
        singular: 'artigo', search: true,
        columns: [column('title', 'Título'), column('category', 'Categoria'), column('target_role', 'Perfil'), column('is_published', 'Publicação')],
        fields: [
            field('title', 'Título', 'text', true, null, 160), field('slug', 'Identificador do artigo', 'text', true, null, 180),
            field('category', 'Categoria', 'text', true, null, 80), field('target_role', 'Perfil', 'select', true, 'roles'),
            field('sort_order', 'Ordem', 'number'), field('content', 'Conteúdo', 'textarea'), field('is_published', 'Publicado', 'checkbox', false),
        ],
    },
    versoes: {
        singular: 'release',
        columns: [column('version', 'Versão'), column('title', 'Título'), column('published_at', 'Publicada em'), column('is_published', 'Publicação')],
        fields: [
            field('version', 'Versão', 'text', true, null, 30), field('title', 'Título', 'text', true, null, 160),
            field('summary', 'Resumo', 'textarea'), field('github_tag_url', 'URL da tag', 'url', false, null, 255),
        ],
    },
};

const status = {
    draft: ['Rascunho', 'neutral'], open: ['Aberto', 'highlight'], closed: ['Encerrado', 'good'],
};
const roleLabels = { all: 'Todos os perfis', coordenador: 'Coordenadores', rh: 'Recursos Humanos', gestao: 'Gestão' };
const changeLabels = { new: 'Novidade', improved: 'Melhoria', fixed: 'Correção' };

export function collectionState() {
    return {
        rows: [], loading: false, busy: false, message: '', problem: '', fieldErrors: {},
        pagination: { current_page: 1, last_page: 1 },
        requestId: 0,
        async requestRows(path) {
            const current = ++this.requestId;
            this.loading = true;
            this.problem = '';
            try {
                const page = await api(path);
                if (current !== this.requestId) return;
                this.rows = page.data;
                this.pagination = page;
            } catch (error) {
                if (current !== this.requestId) return;
                this.rows = [];
                this.pagination = { current_page: 1, last_page: 1 };
                this.problem = error.message;
            } finally {
                if (current === this.requestId) this.loading = false;
            }
        },
        fieldError(name) { return this.fieldErrors[name]?.[0] ?? ''; },
        formatDate,
    };
}

export function recordModule(config) {
    return {
        ...collectionState(),
        config, schema: schemas[config.kind], manage: false, filters: { search: '', category: '', target_role: '' },
        lookup: { departments: [], jobs: [], roles: (config.roles ?? []).map((id) => ({ id, name: roleLabels[id] })) },
        mode: '', selected: null, values: {}, dialogProblem: '', changes: [], action: null, reason: '',
        questions: [], question: null, questionsTemplate: null,
        get columns() {
            if (this.config.kind === 'versoes' && !this.manage) return [...this.schema.columns, column('read', 'Leitura')];
            return this.schema.columns;
        },
        get canWrite() { return Boolean(config.canWrite && (!config.manageList || this.manage)); },
        get fields() { return this.schema.fields ?? []; },
        get editorFields() {
            return config.kind === 'funcionarios' && config.coordinator && !this.selected
                ? this.fields.filter((entry) => entry.name !== 'is_active') : this.fields;
        },
        get visibleRoles() { return this.manage ? config.roles : config.readableRoles; },
        get dialogTitle() {
            if (this.mode === 'edit') return this.selected ? 'Editar ' + this.schema.singular : 'Cadastrar ' + this.schema.singular;
            if (this.mode === 'questions') return 'Perguntas do questionário';
            if (this.mode === 'duplicate') return 'Duplicar questionário';
            if (this.mode === 'confirm') return this.action?.title ?? 'Confirmar ação';
            return 'Detalhes';
        },
        init() { this.load(); },
        load(page = 1) {
            const params = { page, ...(this.schema.search ? this.filters : {}) };
            return this.requestRows(queryUrl(this.manage ? config.manageList : config.list, params));
        },
        tab(manage) {
            this.manage = manage;
            this.filters = { search: '', category: '', target_role: '' };
            this.message = '';
            this.load();
        },
        cell(row, key) {
            if (key === 'scope') return this.scopeLabel(row);
            if (key === 'department.name') return row.department?.name ?? '—';
            if (key === 'job_title.name') return row.job_title?.name ?? (this.lookup.jobs.find((job) => job.id === row.job_title_id)?.name ?? '—');
            if (['created_at', 'starts_at', 'ends_at', 'published_at'].includes(key)) return formatDate(row[key]);
            if (key === 'target_role') return roleLabels[row[key]] ?? '—';
            if (key === 'status') return status[row[key]]?.[0] ?? '—';
            if (key === 'is_active') return row[key] ? 'Ativo' : 'Inativo';
            if (key === 'is_published') return row[key] ? 'Publicado' : 'Rascunho';
            if (key === 'read') return row[key] ? 'Lida' : 'Não lida';
            if (key === 'formatted_cpf') return row[key] ?? (maskCpf(row.cpf) || '—');
            return row[key] ?? '—';
        },
        scopeLabel({ job_title_id: job, department_id: department }) {
            if (job && department) return 'Complementar por setor e cargo';
            if (job) return 'Complementar por cargo';
            if (department) return 'Complementar por setor';
            return 'Padrão institucional';
        },
        badge(row, key) {
            if (key === 'status') return status[row[key]]?.[1] ?? 'neutral';
            if (key === 'is_active' || key === 'is_published' || key === 'read') return row[key] ? 'highlight' : 'neutral';
            return '';
        },
        canEdit(row) { return this.canWrite && (!config.coordinator || config.kind !== 'funcionarios' || row.is_active); },
        history(row) { return queryUrl(config.history, { employee: row.id }); },
        changeLabel(type) { return changeLabels[type] ?? ''; },
        showDialog(mode, row = null) {
            this.mode = mode;
            this.selected = row;
            this.dialogProblem = '';
            this.fieldErrors = {};
            if (!this.$refs.dialog.open) this.$refs.dialog.showModal();
        },
        async detail(row) {
            this.showDialog('detail', row);
            if (!config.item) return;
            const key = config.kind === 'ajuda' && !this.manage ? row.slug : row.id;
            const path = this.manage && config.kind === 'ajuda' ? config.manageItem : config.item;
            try {
                const current = await api(endpoint(path, key));
                if (this.mode === 'detail' && this.selected?.id === row.id) {
                    this.selected = config.kind === 'versoes' && !this.manage ? { ...current, read: row.read } : current;
                }
            } catch (error) {
                if (this.mode === 'detail' && this.selected?.id === row.id) this.dialogProblem = error.message;
            }
        },
        adjacent(row, step) {
            const index = this.rows.findIndex((entry) => entry.id === row.id);
            return this.rows[index + step] ?? null;
        },
        async openEditor(row = null) {
            if (row && !this.canEdit(row)) return;
            this.values = Object.fromEntries(this.fields.map((entry) => {
                let value = row?.[entry.name];
                if (entry.type === 'date' && value) value = value.slice(0, 10);
                if (entry.name === 'cpf') value = maskCpf(value);
                if (entry.type === 'select' && value !== null && value !== undefined) value = String(value);
                if (entry.type === 'checkbox') value = value ?? (config.kind !== 'questionarios');
                return [entry.name, value ?? { target_role: 'all', sort_order: 1 }[entry.name] ?? ''];
            }));
            this.changes = row?.changes?.map((change) => ({ ...change })) ?? [{ type: 'new', text: '' }];
            this.showDialog('edit', row);
            await this.loadOptions(this.fields);
            if (config.kind === 'funcionarios' && config.coordinator && !row && this.mode === 'edit'
                && this.lookup.departments.some((sector) => sector.id === config.primaryDepartment)) {
                this.values.department_id = String(config.primaryDepartment);
            }
        },
        async loadOptions(fields) {
            this.busy = true;
            try {
                await Promise.all([...new Set(fields.map((entry) => entry.lookup).filter((key) => key && key !== 'roles'))].map(async (key) => {
                    this.lookup[key] = await allPages(config[key]);
                }));
            } catch (error) {
                this.dialogProblem = error.message;
            } finally {
                this.busy = false;
            }
        },
        async saveRecord() {
            if (this.busy) return;
            const body = {};
            for (const entry of this.fields) {
                const value = this.values[entry.name];
                body[entry.name] = entry.type === 'checkbox' ? Boolean(value) :
                    ['select', 'number'].includes(entry.type) && entry.lookup !== 'roles' ? (value === '' ? null : Number(value)) :
                        value === '' && !entry.required ? null : value;
            }
            if (config.kind === 'versoes') body.changes = this.changes;
            const row = this.selected;
            const path = row ? endpoint(config.manageItem ?? config.item, row.id) : config.store;
            this.busy = true;
            this.dialogProblem = '';
            this.fieldErrors = {};
            try {
                const saved = await api(path, row ? 'PATCH' : 'POST', body);
                this.$refs.dialog.close();
                this.message = row ? 'Alterações salvas.' : 'Cadastro concluído.';
                await this.load(row ? this.pagination.current_page : 1);
                if (!row && config.kind === 'questionarios') await this.editQuestions(saved);
            } catch (error) {
                this.dialogProblem = error.message;
                this.fieldErrors = error.fields ?? {};
            } finally {
                this.busy = false;
            }
        },
        confirm(kind, row) {
            const actions = {
                approve: ['Aprovar cadastro', 'O coordenador poderá acessar o painel.', config.approve, 'POST', 'Cadastro aprovado.'],
                reject: ['Rejeitar cadastro', 'O coordenador continuará sem acesso ao painel.', config.reject, 'POST', 'Cadastro rejeitado.'],
                remove: ['Excluir cadastro', 'O registro deixará de aparecer nas listagens.', config.item, 'DELETE', 'Registro excluído.'],
                deactivate: ['Inativar funcionário', 'O funcionário deixará de estar disponível para novas avaliações.', config.item, 'PATCH', 'Funcionário inativado.'],
                open: ['Abrir ciclo', 'O ciclo ficará disponível para avaliações.', config.open, 'POST', 'Ciclo aberto.'],
                close: ['Encerrar ciclo', 'O ciclo deixará de aceitar novas avaliações.', config.close, 'POST', 'Ciclo encerrado.'],
                publish: ['Publicar versão', 'As novidades ficarão disponíveis aos usuários.', config.publish, 'POST', 'Versão publicada.'],
            };
            const [title, text, path, method, success] = actions[kind];
            this.action = { kind, title, text, path: endpoint(path, row.id), method, success };
            this.reason = '';
            this.showDialog('confirm', row);
        },
        async runAction() {
            if (this.busy) return;
            this.busy = true;
            this.dialogProblem = '';
            try {
                const body = this.action.kind === 'reject' ? { rejection_reason: this.reason || null }
                    : this.action.kind === 'deactivate' ? { is_active: false } : undefined;
                await api(this.action.path, this.action.method, body);
                this.$refs.dialog.close();
                this.message = this.action.success;
                await this.load();
            } catch (error) {
                this.dialogProblem = error.message;
                this.fieldErrors = error.fields ?? {};
            } finally {
                this.busy = false;
            }
        },
        async markRelease(row) {
            if (this.busy || !row.is_published) return;
            this.busy = true;
            try {
                await api(endpoint(config.markRead, row.id), 'POST');
                row.read = true;
                this.message = 'Leitura registrada.';
                await this.load(this.pagination.current_page);
            } catch (error) { this.dialogProblem = error.message; }
            finally { this.busy = false; }
        },
        async createDuplicate(row) {
            this.values = { job_title_id: '', department_id: '', is_active: false };
            this.showDialog('duplicate', row);
            await this.loadOptions([{ lookup: 'jobs' }, { lookup: 'departments' }]);
        },
        async duplicate() {
            if (this.busy) return;
            this.busy = true;
            try {
                await api(endpoint(config.duplicate, this.selected.id), 'POST', {
                    job_title_id: this.values.job_title_id === '' ? null : Number(this.values.job_title_id),
                    department_id: this.values.department_id === '' ? null : Number(this.values.department_id),
                    is_active: this.values.is_active,
                });
                this.$refs.dialog.close();
                this.message = 'Questionário duplicado.';
                await this.load();
            } catch (error) { this.dialogProblem = error.message; }
            finally { this.busy = false; }
        },
        async editQuestions(row) {
            this.questionsTemplate = row;
            this.questions = [];
            this.question = null;
            this.showDialog('questions', row);
            await this.refreshQuestions();
        },
        async refreshQuestions() {
            try {
                this.questions = await allPages(endpoint(config.questions, this.questionsTemplate.id));
            } catch (error) { this.dialogProblem = error.message; }
        },
        chooseQuestion(row = null) {
            this.question = row ? { ...row } : {
                question_text: '', helper_text: '', is_active: true,
                sort_order: Math.min(65535, Math.max(0, ...this.questions.map((entry) => entry.sort_order)) + 1),
            };
        },
        async saveQuestion() {
            if (this.busy) return;
            this.busy = true;
            this.dialogProblem = '';
            try {
                const { id, question_text, helper_text, is_active, sort_order } = this.question;
                const path = id ? endpoint(config.question, this.questionsTemplate.id, id) : endpoint(config.questions, this.questionsTemplate.id);
                await api(path, id ? 'PATCH' : 'POST', { question_text, helper_text: helper_text || null, is_active, sort_order: Number(sort_order) });
                this.question = null;
                await this.refreshQuestions();
                await this.load(this.pagination.current_page);
            } catch (error) { this.dialogProblem = error.message; }
            finally { this.busy = false; }
        },
        async changeQuestion(row, update) {
            await api(endpoint(config.question, this.questionsTemplate.id, row.id), 'PATCH', update);
        },
        async moveQuestion(index, step) {
            if (this.busy || !this.questions[index + step]) return;
            this.busy = true;
            this.dialogProblem = '';
            const ordered = [...this.questions];
            [ordered[index], ordered[index + step]] = [ordered[index + step], ordered[index]];
            try {
                this.questions = await api(endpoint(config.reorder, this.questionsTemplate.id), 'PATCH', {
                    question_ids: ordered.map((row) => row.id),
                });
            } catch (error) {
                this.dialogProblem = error.message;
                await this.refreshQuestions();
            } finally { this.busy = false; }
        },
        async toggleQuestion(row) {
            if (this.busy) return;
            this.busy = true;
            this.dialogProblem = '';
            try {
                await this.changeQuestion(row, { is_active: !row.is_active });
                await this.refreshQuestions();
            } catch (error) { this.dialogProblem = error.message; }
            finally { this.busy = false; }
        },
        maskInput(event) { this.values.cpf = maskCpf(event.target.value); event.target.value = this.values.cpf; },
    };
}

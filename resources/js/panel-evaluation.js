import { allPages, api, endpoint, formatScore, queryUrl } from './http.js';
import { scoreBand } from './landing.js';
import { collectionState } from './panel-records.js';

export function evaluationModule(config) {
    return {
        ...collectionState(),
        cycles: [], cycleId: '', employee: null, questionnaires: [], scores: {}, notes: '',
        loadingCycles: true, loadingQuestionnaire: false, dialogProblem: '',
        formatScore,
        get average() {
            const standard = this.questionnaires.find((questionnaire) => questionnaire.type === 'standard');
            const values = standard?.questions.filter((question) => this.answered(question)).map((question) => this.scores[question.id]) ?? [];
            if (values.length === 0) return null;

            const sum = values.reduce((total, value) => total + value, 0);
            return Math.round(sum * 100 / values.length) / 100;
        },
        get band() { return this.average === null ? { key: 'neutral', label: 'Sem notas' } : scoreBand(this.average); },
        get complete() {
            return this.questionnaires.some((questionnaire) => questionnaire.type === 'standard' && questionnaire.questions.length)
                && this.questionnaires.every((questionnaire) => this.answeredCount(questionnaire) === questionnaire.questions.length);
        },
        answered(question) {
            const score = this.scores[question.id];
            return Number.isInteger(score) && score >= 0 && score <= 10;
        },
        answeredCount(questionnaire) { return questionnaire.questions.filter((question) => this.answered(question)).length; },
        async init() {
            try {
                this.cycles = (await allPages(config.cycles)).filter((cycle) => cycle.status === 'open');
                if (this.cycles.length) {
                    this.cycleId = String(this.cycles[0].id);
                    await this.load();
                }
            } catch (error) {
                this.problem = error.message;
            } finally {
                this.loadingCycles = false;
            }
        },
        load(page = 1) {
            if (!this.cycleId) return;
            return this.requestRows(queryUrl(endpoint(config.eligible, this.cycleId), { page }));
        },
        async begin(row) {
            if (row.evaluated || this.loadingQuestionnaire) return;
            this.employee = row;
            this.questionnaires = [];
            this.scores = {};
            this.notes = '';
            this.dialogProblem = '';
            this.loadingQuestionnaire = true;
            if (!this.$refs.dialog.open) this.$refs.dialog.showModal();
            try {
                const result = await api(endpoint(config.questionnaire, this.cycleId, row.id));
                this.questionnaires = result.questionnaires;
            } catch (error) {
                this.dialogProblem = error.message;
            } finally {
                this.loadingQuestionnaire = false;
            }
        },
        async submit() {
            if (!this.complete || this.busy) return;
            this.busy = true;
            this.dialogProblem = '';
            try {
                const saved = await api(endpoint(config.submit, this.cycleId, this.employee.id), 'POST', {
                    answers: this.scores, notes: this.notes || null,
                });
                this.$refs.dialog.close();
                this.message = 'Avaliação registrada com média oficial de ' + formatScore(saved.average_score) + '.';
                await this.load(this.pagination.current_page);
            } catch (error) {
                this.dialogProblem = error.message;
                if (error.fields?.evaluation) await this.load(this.pagination.current_page);
            } finally {
                this.busy = false;
            }
        },
    };
}

const classificationNames = { critical: 'Alerta grave', warning: 'Atenção', good: 'Bom desempenho', highlight: 'Destaque' };

export function reportModule(config) {
    return {
        ...collectionState(),
        filters: { evaluation_cycle_id: '', department_id: '', job_title_id: '', classification: '', search: '' },
        applied: {},
        options: { cycles: [], departments: [], jobs: [] },
        employee: config.initialEmployee,
        selected: null, detailsProblem: '', detailsLoading: false, classificationNames, formatScore,
        get exportUrl() { return queryUrl(config.export, { ...this.applied, employee_id: this.employee }); },
        get historyName() { return this.rows[0]?.employee?.name ?? 'Histórico individual'; },
        async init() {
            try { this.options = await api(config.options); }
            catch (error) { this.message = error.message; }
            await this.load();
        },
        load(page = 1) {
            const path = this.employee === null ? config.list : endpoint(config.employeeHistory, this.employee);
            return this.requestRows(queryUrl(path, { ...this.applied, page }));
        },
        apply() { this.applied = { ...this.filters }; this.load(); },
        reset() {
            for (const key of Object.keys(this.filters)) this.filters[key] = '';
            this.applied = {};
            this.load();
        },
        filterEmployee(id) {
            this.employee = id;
            const url = new URL(window.location.href);
            if (id === null) url.searchParams.delete('employee');
            else url.searchParams.set('employee', id);
            window.history.replaceState(null, '', url);
            this.load();
        },
        async details(row) {
            this.detailsLoading = true;
            this.detailsProblem = '';
            this.selected = row;
            if (!this.$refs.dialog.open) this.$refs.dialog.showModal();
            try { this.selected = await api(endpoint(config.details, row.id)); }
            catch (error) { this.detailsProblem = error.message; }
            finally { this.detailsLoading = false; }
        },
        print() { window.print(); },
    };
}

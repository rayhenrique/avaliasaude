import { formatScore } from './http.js';

const bands = {
    critical: { label: 'Alerta Grave', icon: '!', description: 'Nota abaixo de 6,00 acende alerta grave no painel do RH e Gestão.' },
    warning: { label: 'Atenção', icon: '↗', description: 'Sinaliza necessidade de chamar o funcionário para conversa e alinhamento.' },
    good: { label: 'Bom Desempenho', icon: '✓', description: 'Desempenho consistente e dentro das metas do setor.' },
    highlight: { label: 'Destaque', icon: '✧', description: 'Reconhecimento de excelência no ciclo avaliativo.' },
};

export function scoreBand(score) {
    const key = score < 6 ? 'critical' : score < 8 ? 'warning' : score <= 9 ? 'good' : 'highlight';
    return { key, ...bands[key] };
}

export function scoreSimulator() {
    return {
        score: 8.5,
        get band() { return scoreBand(this.score); },
        get formatted() { return formatScore(this.score); },
    };
}

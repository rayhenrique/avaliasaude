export function endpoint(template, id, child) {
    return template.replace('__id__', () => encodeURIComponent(id ?? ''))
        .replace('__child__', () => encodeURIComponent(child ?? ''));
}

export function queryUrl(path, values = {}) {
    const url = new URL(path, window.location.origin);
    for (const [key, value] of Object.entries(values)) {
        if (value !== null && value !== undefined && value !== '') {
            url.searchParams.set(key, value);
        }
    }
    return url.href;
}

export async function api(path, method = 'GET', body) {
    const url = new URL(path, window.location.origin);
    if (url.origin !== window.location.origin) throw new Error('O endereço solicitado é inválido.');

    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (method !== 'GET') {
        headers['X-CSRF-TOKEN'] = document.querySelector('meta[name=csrf-token]')?.content ?? '';
    }
    if (body !== undefined) headers['Content-Type'] = 'application/json';

    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers,
        body: body === undefined ? undefined : JSON.stringify(body),
    });

    if (response.status === 204) return null;
    const result = (response.headers.get('content-type') ?? '').includes('application/json') ? await response.json() : null;
    if (response.ok && result !== null) return result;

    const messages = {
        401: 'Sua sessão terminou. Entre novamente.',
        403: 'Você não tem acesso a esta operação.',
        404: 'O registro solicitado não está disponível.',
        419: 'Sua sessão expirou. Atualize a página e tente novamente.',
    };
    const error = new Error(messages[response.status] ?? (result?.errors ? Object.values(result.errors).flat()[0] : null)
        ?? (response.status < 500 ? result?.message : null) ?? 'Não foi possível concluir a operação. Tente novamente.');
    error.fields = result?.errors ?? {};
    throw error;
}

export async function allPages(path) {
    const items = [];
    for (let next = path; next;) {
        const result = await api(next);
        items.push(...result.data);
        next = result.next_page_url;
    }
    return items;
}

export const formatDate = (value, time = false) => {
    if (!value) return '—';
    if (!time) return value.slice(0, 10).split('-').reverse().join('/');
    return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(value));
};

export const formatScore = (value) => value === null || value === undefined
    ? '—'
    : new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value));

export const maskCpf = (value) => {
    const digits = String(value ?? '').replace(/\D/g, '').slice(0, 11);
    return digits.replace(/^(\d{3})(\d)/, '$1.$2')
        .replace(/^(\d{3}\.\d{3})(\d)/, '$1.$2')
        .replace(/(\.\d{3})(\d{1,2})$/, '$1-$2');
};

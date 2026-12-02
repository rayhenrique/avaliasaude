import { api, queryUrl } from './http';

export function releaseNotice(url) {
    return {
        error: '',
        busy: false,
        init() {
            this.$nextTick(() => this.$refs.notice.showModal());
        },
        async markRead() {
            if (this.busy || !url) return;
            this.busy = true;
            this.error = '';
            try {
                const result = await api(queryUrl(url, { next: 1 }), 'POST');
                if (result?.has_unread) {
                    window.location.reload();
                    return;
                }
                this.$refs.notice.close();
                this.$dispatch('release-read');
            } catch (error) {
                this.error = error.message;
            } finally {
                this.busy = false;
            }
        },
    };
}

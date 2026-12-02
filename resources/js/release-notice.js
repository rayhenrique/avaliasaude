import { api } from './http';

export function releaseNotice(url, automatic) {
    return {
        error: '',
        busy: false,
        init() {
            if (automatic) this.$nextTick(() => this.open());
        },
        open() {
            if (!this.$refs.notice.open) this.$refs.notice.showModal();
        },
        async markRead() {
            if (this.busy || !url) return;
            this.busy = true;
            this.error = '';
            try {
                await api(url, 'POST');
                this.$refs.notice.close();
            } catch (error) {
                this.error = error.message;
            } finally {
                this.busy = false;
            }
        },
    };
}

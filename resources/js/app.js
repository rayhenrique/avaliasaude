import Alpine from 'alpinejs';
import { scoreSimulator } from './landing';
import { recordModule } from './panel-records';
import { evaluationModule, reportModule } from './panel-evaluation';
import { releaseNotice } from './release-notice';
import { userModule } from './panel-users';

Alpine.data('scoreSimulator', scoreSimulator);
Alpine.data('recordModule', recordModule);
Alpine.data('evaluationModule', evaluationModule);
Alpine.data('reportModule', reportModule);
Alpine.data('releaseNotice', releaseNotice);
Alpine.data('userModule', userModule);
window.Alpine = Alpine;
Alpine.start();

if (document.querySelector('.landing-page')) {
    import('./scroll-animations').then(({ animateLanding }) => animateLanding()).catch(() => {
        // All landing content remains visible if animations cannot load.
    });
}

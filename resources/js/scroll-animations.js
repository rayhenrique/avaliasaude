import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

export function animateLanding() {
    gsap.registerPlugin(ScrollTrigger);
    gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
        gsap.timeline().from('[data-hero]', { y: 18, autoAlpha: 0, duration: 0.6, stagger: 0.08, ease: 'power2.out' });
        document.querySelectorAll('[data-reveal-group]').forEach((group) => {
            gsap.from(group.querySelectorAll('[data-reveal]'), {
                y: 20,
                autoAlpha: 0,
                duration: 0.45,
                stagger: 0.1,
                ease: 'power2.out',
                scrollTrigger: { trigger: group, start: 'top 85%', once: true },
            });
        });
    });
}

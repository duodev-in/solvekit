/**
 * Subtle page motion: elements marked [data-reveal] fade up as they scroll into view, and
 * [data-count-to] numbers count up once. Nothing is hidden unless this script runs, and visitors
 * who ask their system for reduced motion get the finished page with no animation.
 */
const COUNT_DURATION_MS = 900;

function countUp(node) {
    const target = Number(node.dataset.countTo);

    if (!Number.isFinite(target) || target <= 0) {
        return;
    }

    const start = performance.now();

    const frame = (now) => {
        const progress = Math.min((now - start) / COUNT_DURATION_MS, 1);
        const eased = 1 - (1 - progress) ** 3;

        node.textContent = Math.round(target * eased).toLocaleString('en-US');

        if (progress < 1) {
            requestAnimationFrame(frame);
        }
    };

    requestAnimationFrame(frame);
}

export function initMotion() {
    const reveals = [...document.querySelectorAll('[data-reveal]')];
    const counters = [...document.querySelectorAll('[data-count-to]')];

    if ((reveals.length === 0 && counters.length === 0) || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            observer.unobserve(entry.target);

            if (entry.target.hasAttribute('data-count-to')) {
                countUp(entry.target);
            } else {
                entry.target.classList.add('is-visible');
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

    reveals.forEach((node) => {
        // Only content below the first screen starts hidden, so nothing visible on load ever flashes.
        if (node.getBoundingClientRect().top > window.innerHeight * 0.9) {
            node.classList.add('reveal-pending');
            observer.observe(node);
        }
    });

    counters.forEach((node) => observer.observe(node));
}

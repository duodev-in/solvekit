import { addUsed, parseUsed, PROMPTED_KEY, SESSION_KEY, shouldPrompt, USED_KEY } from './rating-rules.js';

/**
 * Star rating prompt on calculator pages (markup: resources/views/components/site-rating.blade.php).
 *
 * Counts calculators that showed a result after the visitor changed an input or picked an example,
 * remembers them in localStorage, and slides in a small card once enough different calculators were
 * used (rules in rating-rules.js). It never takes focus on its own and never covers the result:
 * it sits in the bottom corner and can be closed with the X or Escape. Without storage it never shows.
 */
const SHOW_DELAY_MS = 1500;
const THANKS_MS = 4000;

const storage = (name) => {
    try {
        return window[name];
    } catch {
        return null;
    }
};

const read = (store, key) => {
    try {
        return store?.getItem(key) ?? null;
    } catch {
        return null;
    }
};

const write = (store, key, value) => {
    try {
        store?.setItem(key, value);

        return true;
    } catch {
        return false;
    }
};

async function postJson(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        },
        body: JSON.stringify(body),
        credentials: 'same-origin',
    });
    const data = await response.json().catch(() => null);

    if (!response.ok || data?.status !== 'ok') {
        throw new Error('Rating request failed');
    }

    return data;
}

export function initSiteRating() {
    const card = document.querySelector('[data-site-rating]');
    const calculator = document.querySelector('[data-calc-root]');
    const local = storage('localStorage');
    const session = storage('sessionStorage');

    if (!card || !calculator || !write(local, 'solvekit-probe', '1')) {
        return;
    }

    const path = window.location.pathname;
    const step = (name) => card.querySelector(`[data-step="${name}"]`);
    const error = card.querySelector('[data-error]');
    const textarea = card.querySelector('textarea');
    const counter = card.querySelector('[data-count]');
    const honeypot = card.querySelector('[data-rating-hp]');
    let scheduled = false;
    let saved = null;
    let chosen = 0;

    const hide = () => {
        card.hidden = true;
    };

    const show = () => {
        card.hidden = false;
        write(local, PROMPTED_KEY, String(Date.now()));
        write(session, SESSION_KEY, '1');
    };

    const recordResult = () => {
        const result = calculator.querySelector('[data-calc-result]');

        if (result?.dataset.state !== 'ready') {
            return;
        }

        const used = addUsed(parseUsed(read(local, USED_KEY)), path);
        write(local, USED_KEY, JSON.stringify(used));

        if (!scheduled && shouldPrompt({ used, promptedAt: read(local, PROMPTED_KEY), now: Date.now(), promptedThisSession: read(session, SESSION_KEY) === '1' })) {
            scheduled = true;
            window.setTimeout(show, SHOW_DELAY_MS);
        }
    };

    // Let the calculator render first, then check whether it shows a result.
    const afterUpdate = (event) => {
        if (event.isTrusted) {
            window.requestAnimationFrame(() => window.requestAnimationFrame(recordResult));
        }
    };

    calculator.addEventListener('input', afterUpdate);
    calculator.addEventListener('change', afterUpdate);
    calculator.addEventListener('click', (event) => {
        if (event.target.closest('[data-calc-example]')) {
            afterUpdate(event);
        }
    });

    const finish = () => {
        step('rate').hidden = true;
        step('comment').hidden = true;
        error.hidden = true;
        step('thanks').hidden = false;
        window.setTimeout(hide, THANKS_MS);
    };

    const rate = async (value, buttons) => {
        chosen = value;
        buttons.forEach((button) => {
            button.disabled = true;
        });
        error.hidden = true;

        try {
            saved = await postJson(card.dataset.storeUrl, {
                rating: value,
                tool_path: path,
                calculators_used: parseUsed(read(local, USED_KEY)).length,
                website: honeypot?.value ?? '',
            });
            card.querySelector('[data-chosen]').textContent = `You rated SolveKit ${value} out of 5.`;
            card.querySelector('[data-label-high]').hidden = value < 4;
            card.querySelector('[data-label-low]').hidden = value >= 4;
            step('rate').hidden = true;
            step('comment').hidden = false;
        } catch {
            buttons.forEach((button) => {
                button.disabled = false;
            });
            error.hidden = false;
        }
    };

    card.addEventListener('click', (event) => {
        const star = event.target.closest('[data-star]');

        if (star) {
            rate(Number(star.dataset.star), card.querySelectorAll('[data-star]'));

            return;
        }

        if (event.target.closest('[data-rating-close]')) {
            hide();
        } else if (event.target.closest('[data-skip]')) {
            finish();
        }
    });

    step('comment').addEventListener('submit', async (event) => {
        event.preventDefault();
        const comment = textarea.value.trim().slice(0, 500);

        if (comment === '' || !saved?.id) {
            finish();

            return;
        }

        const submit = step('comment').querySelector('[type="submit"]');
        submit.disabled = true;
        error.hidden = true;

        try {
            await postJson(card.dataset.commentUrl.replace(/\/0\/comment$/, `/${saved.id}/comment`), { token: saved.token, comment });
            finish();
        } catch {
            submit.disabled = false;
            error.hidden = false;
        }
    });

    textarea.addEventListener('input', () => {
        counter.textContent = `${textarea.value.length} / 500`;
    });

    card.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.stopPropagation();

            if (chosen && !step('comment').hidden) {
                finish();
            } else {
                hide();
            }
        }
    });
}
